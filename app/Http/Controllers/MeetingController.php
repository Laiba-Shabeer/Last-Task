<?php
namespace App\Http\Controllers;


use App\Http\Requests\MeetingRequest;
use App\Models\Meeting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MeetingController extends Controller
{
    public function index(Request $request)
    {
        //  filter by date, organizer, participant
        $query = Meeting::with(['participants','organizer']);
        if ($request->has('date')) {
            $date = Carbon::parse($request->date)->toDateString();
            $query->whereDate('starts_at', $date);
        }
        return response()->json($query->paginate(12));
    }

    public function store(MeetingRequest $request)
    {
        $data = $request->validated();
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $data['starts_at']);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $data['ends_at']);
        $participantIds = $data['participants'] ?? [];
        // ensure organizer is included
        $participantIds[] = $request->user()->id;
        $participantIds = array_unique($participantIds);

        // Conflict check
        $overlap = Meeting::whereHas('participants', function($q) use ($participantIds) {
                $q->whereIn('users.id', $participantIds);
            })
            ->where(function($q) use ($start,$end){
                $q->whereBetween('starts_at', [$start, $end])
                  ->orWhereBetween('ends_at', [$start, $end])
                  ->orWhere(function($q) use ($start,$end){
                      $q->where('starts_at', '<=', $start)->where('ends_at', '>=', $end);
                  });
            })->exists();

        if ($overlap) {
            return response()->json(['message' => 'One or more participants have an overlapping meeting.'], 422);
        }

        // Save meeting & participants in transaction
        $meeting = DB::transaction(function() use ($data, $participantIds, $request) {
            $m = Meeting::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'organizer_id' => $request->user()->id,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => $data['status'] ?? 'scheduled'
            ]);
            $m->participants()->sync($participantIds);
            return $m;
        });

        //  broadcast MeetingCreated event here

        return response()->json(['message' => 'Meeting created', 'meeting' => $meeting->load('participants')], 201);
    }

    public function show(Meeting $meeting)
    {
        return response()->json($meeting->load('participants','organizer'));
    }

    public function update(MeetingRequest $request, Meeting $meeting)
    {


        $data = $request->validated();
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $data['starts_at']);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $data['ends_at']);
        $participantIds = $data['participants'] ?? $meeting->participants()->pluck('users.id')->toArray();
        $participantIds[] = $meeting->organizer_id;
        $participantIds = array_unique($participantIds);

        $overlap = Meeting::where('id', '!=', $meeting->id)
            ->whereHas('participants', function($q) use ($participantIds) {
                $q->whereIn('users.id', $participantIds);
            })
            ->where(function($q) use ($start,$end){
                $q->whereBetween('starts_at', [$start, $end])
                  ->orWhereBetween('ends_at', [$start, $end])
                  ->orWhere(function($q) use ($start,$end){
                      $q->where('starts_at','<=',$start)->where('ends_at','>=',$end);
                  });
            })->exists();

        if ($overlap) {
            return response()->json(['message' => 'One or more participants have an overlapping meeting.'], 422);
        }

        $meeting->update([
            'title' => $data['title'] ?? $meeting->title,
            'description' => $data['description'] ?? $meeting->description,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'status' => $data['status'] ?? $meeting->status,
        ]);
        $meeting->participants()->sync($participantIds);

        return response()->json(['message' => 'Meeting updated', 'meeting' => $meeting->fresh('participants')]);
    }

    public function destroy(Meeting $meeting)
    {

        $meeting->delete();
        return response()->json(['message' => 'Meeting deleted.']);
    }
}
