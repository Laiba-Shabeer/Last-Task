<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Meeting extends Model
{
    use HasFactory;

    protected $fillable = [
        'title','description','organizer_id','starts_at','ends_at','status'
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function participants()
    {
        return $this->belongsToMany(User::class, 'meeting_user')->withTimestamps();
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }
}
