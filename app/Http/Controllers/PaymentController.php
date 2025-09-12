<?php
namespace App\Http\Controllers;

use Stripe\Stripe;
use Stripe\Webhook;
use App\Models\User;
use App\Models\Wallet;
use Stripe\PaymentIntent;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\DepositRequest;
use App\Http\Requests\TransferRequest;
use App\Http\Requests\WithdrawRequest;


class PaymentController extends Controller
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    // 1) Create a deposit transaction and PaymentIntent -> return client_secret
    public function deposit(DepositRequest $req)
    {
        $user = $req->user();
        $amount = round($req->input('amount'), 2);
        $currency = config('app.currency', env('CURRENCY', 'usd'));

        // create pending transaction
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => $amount,
            'status' => 'pending',
            'meta' => ['source' => 'stripe']
        ]);

        // create Stripe PaymentIntent (amount in cents)
        $pi = PaymentIntent::create([
            'amount' => (int) round($amount * 100),
            'currency' => $currency,
            'metadata' => ['transaction_id' => $transaction->id],
        ]);

        // save payment intent id
        $transaction->update(['payment_intent_id' => $pi->id]);

        return response()->json([
            'message' => 'PaymentIntent created',
            'transaction' => $transaction,
            'client_secret' => $pi->client_secret,
        ], 201);
    }

    // 2) Withdraw - for demo: create withdraw transaction and mark completed immediately (simulate)
    public function withdraw(WithdrawRequest $req)
    {
        $user = $req->user();
        $amount = round($req->input('amount'), 2);

        // atomic check + debit
        return DB::transaction(function() use ($user, $amount, $req) {
            $wallet = $user->wallet()->lockForUpdate()->first();

            if (bccomp($wallet->balance, $amount, 2) < 0) {
                return response()->json(['message' => 'Insufficient balance'], 422);
            }

            // create transaction
            $tx = Transaction::create([
                'user_id' => $user->id,
                'type' => 'withdraw',
                'amount' => $amount,
                'status' => 'pending',
                'meta' => ['method' => $req->method],
            ]);

            // simulate external payout (in real world: call payout provider)
            // Here we mark completed immediately for demo purposes:
            $wallet->debit($amount);

            $tx->update([
                'status' => 'completed',
                'reference' => 'local_withdraw_' . $tx->id
            ]);

            return response()->json(['message' => 'Withdraw completed', 'transaction' => $tx]);
        });
    }

    // 3) Transfer between users (internal)
    public function transfer(TransferRequest $req)
    {
        $from = $req->user();
        $toUser = User::findOrFail($req->input('to_user_id'));
        $amount = round($req->input('amount'), 2);

        return DB::transaction(function() use ($from, $toUser, $amount) {
            $fromWallet = $from->wallet()->lockForUpdate()->first();
            $toWallet = $toUser->wallet()->lockForUpdate()->first();

            if (bccomp($fromWallet->balance, $amount, 2) < 0) {
                return response()->json(['message' => 'Insufficient balance'], 422);
            }

            // debit & credit
            $fromWallet->debit($amount);
            $toWallet->credit($amount);

            // transactions records: one for sender, one for recipient (related_user_id)
            $txOut = Transaction::create([
                'user_id' => $from->id,
                'type' => 'transfer',
                'amount' => $amount,
                'status' => 'completed',
                'related_user_id' => $toUser->id,
                'reference' => 'transfer_out_' . now()->timestamp,
            ]);

            $txIn = Transaction::create([
                'user_id' => $toUser->id,
                'type' => 'deposit', // or 'transfer' - choose your reporting style
                'amount' => $amount,
                'status' => 'completed',
                'related_user_id' => $from->id,
                'reference' => 'transfer_in_' . now()->timestamp,
            ]);

            return response()->json(['message'=>'Transfer completed','sent'=> $txOut, 'received'=> $txIn]);
        });
    }

    // 4) Stripe webhook endpoint - must be public and secured with STRIPE_WEBHOOK_SECRET
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $endpointSecret = config('services.stripe.webhook_secret', env('STRIPE_WEBHOOK_SECRET'));

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch(\UnexpectedValueException $e) {
            return response()->json(['message'=>'Invalid payload'], 400);
        } catch(\Stripe\Exception\SignatureVerificationException $e) {
            return response()->json(['message'=>'Invalid signature'], 400);
        }

        // handle events
        if ($event->type === 'payment_intent.succeeded') {
            $pi = $event->data->object;
            $paymentIntentId = $pi->id;
            // find transaction
            $tx = Transaction::where('payment_intent_id', $paymentIntentId)->first();
            if ($tx && $tx->status !== 'completed') {
                DB::transaction(function() use ($tx, $pi) {
                    $tx->update(['status' => 'completed', 'reference' => $pi->id]);
                    $wallet = $tx->user->wallet()->lockForUpdate()->first();
                    $wallet->credit($tx->amount);
                });
            }
        } elseif ($event->type === 'payment_intent.payment_failed') {
            $pi = $event->data->object;
            $tx = Transaction::where('payment_intent_id', $pi->id)->first();
            if ($tx) $tx->update(['status'=>'failed']);
        }

        return response()->json(['received' => true]);
    }

    // helper: get wallet + transactions
    public function wallet(Request $req)
    {
        $user = $req->user();
        $wallet = $user->load('wallet','wallet')->wallet;
        $transactions = Transaction::where('user_id', $user->id)->orderByDesc('created_at')->paginate(15);
        return response()->json(['wallet' => $wallet, 'transactions' => $transactions]);
    }
}
