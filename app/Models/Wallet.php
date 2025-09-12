<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = ['user_id','balance'];

    public function user() { return $this->belongsTo(User::class); }

    // credit wallet (adds funds)
    public function credit(float $amount) {
        $this->balance = $this->balance + $amount;
        $this->save();
    }

    // debit wallet (subtracts funds) - returns false if insufficient
    public function debit(float $amount): bool {
        if (bccomp($this->balance, $amount, 2) < 0) return false;
        $this->balance = $this->balance - $amount;
        $this->save();
        return true;
    }
}
