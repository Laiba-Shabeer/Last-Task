<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\VideoRoom;
use App\Models\VideoSignal;
use Illuminate\Support\Str;

class VideoController extends Controller
{
    public function createRoom(Request $r)
    {
        $room = VideoRoom::create([
            'name' => $r->name ?? null,
            'room_code' => Str::random(8),
            'owner_id' => $r->user()->id
        ]);
        return response()->json($room, 201);
    }

    public function postSignal(Request $r, $roomId)
    {
        $r->validate([
            'type' => 'required|in:offer,answer,candidate',
            'payload' => 'required|array'
        ]);

        $signal = VideoSignal::create([
            'room_id' => $roomId,
            'sender_id' => $r->user()->id,
            'type' => $r->type,
            'payload' => $r->payload
        ]);

        // Optionally broadcast an event here to room participants
        // event(new \App\Events\VideoSignalCreated($signal));

        return response()->json($signal, 201);
    }

    public function fetchSignals(Request $r, $roomId)
    {
        // optional filtering (e.g. since last id / timestamp)
        $since = $r->query('since_id');
        $query = VideoSignal::where('room_id',$roomId);
        if ($since) $query->where('id','>',$since);
        return response()->json($query->orderBy('id')->get());
    }
}
