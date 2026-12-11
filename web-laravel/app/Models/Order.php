<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'customer_id',
        'driver_id',
        'service_type',
        'sub_type',
        'item_note',
        'pickup_address',
        'pickup_lat',
        'pickup_lng',
        'dropoff_address',
        'dropoff_lat',
        'dropoff_lng',
        'distance_km',
        'fare',
        'commission_amount',
        'driver_net_fare',
        'payment_method',
        'status',
        'require_qr_code',
        'qr_code_value',
        'qr_verified_at',
    ];

    protected $casts = [
        'pickup_lat' => 'float',
        'pickup_lng' => 'float',
        'dropoff_lat' => 'float',
        'dropoff_lng' => 'float',
        'distance_km' => 'float',
        'fare' => 'integer',
        'commission_amount' => 'integer',
        'driver_net_fare' => 'integer',
        'require_qr_code' => 'boolean',
        'qr_verified_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
