<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'approval_status',
        'region',
        'wallet_balance',
        'points',
        'is_active',
        'api_token',
        'biometric_verified_at',
        'face_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'wallet_balance' => 'integer',
            'points' => 'integer',
            'is_active' => 'boolean',
            'biometric_verified_at' => 'datetime',
            'face_verified_at' => 'datetime',
        ];
    }

    public function driverProfile(): HasOne
    {
        return $this->hasOne(Driver::class);
    }
}
