<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Driver extends Model
{
    protected $fillable = [
        'user_id',
        'vehicle_type',
        'vehicle_brand',
        'plate_number',
        'ktp_photo',
        'sim_number',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'is_online',
        'current_lat',
        'current_lng',
        'rating',
        'total_trips',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'current_lat' => 'float',
        'current_lng' => 'float',
        'rating' => 'float',
        'total_trips' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
