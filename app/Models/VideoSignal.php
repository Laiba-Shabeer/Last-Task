<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoSignal extends Model {
    protected $fillable = ['room_id','sender_id','type','payload'];
    protected $casts = ['payload' => 'array'];
    public function room(){ return $this->belongsTo(VideoRoom::class); }
    public function sender(){ return $this->belongsTo(User::class,'sender_id'); }
}
