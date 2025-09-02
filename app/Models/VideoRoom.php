<?php

namespace App\Models;

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\Model;

class VideoRoom extends Model {
    protected $fillable = ['name','room_code','owner_id'];
    public function signals(){ return $this->hasMany(VideoSignal::class); }
    public function owner(){ return $this->belongsTo(User::class,'owner_id'); }
}
