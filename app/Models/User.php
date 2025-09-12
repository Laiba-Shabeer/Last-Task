<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name','email','password','bio','portfolio_url','preferences',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'preferences' => 'array',
        'password' => 'hashed',
    ];
    protected static function booted()
{
    static::created(function ($user) {
        $user->wallet()->create();
    });
}

public function wallet()
{
    return $this->hasOne(Wallet::class);
}
}
