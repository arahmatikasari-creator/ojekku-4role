<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceSetting extends Model
{
    protected $fillable = [
        'service_type',
        'label',
        'base_fare',
        'per_km_fare',
        'min_fare',
        'commission_percent',
    ];

    protected $casts = [
        'base_fare' => 'integer',
        'per_km_fare' => 'integer',
        'min_fare' => 'integer',
        'commission_percent' => 'integer',
    ];

    public static function ensureDefaults(): void
    {
        $rows = [
            ['service_type' => 'motor', 'label' => 'Ojek Motor', 'base_fare' => 4000, 'per_km_fare' => 2500, 'min_fare' => 10000, 'commission_percent' => 15],
            ['service_type' => 'mobil', 'label' => 'Ojek Mobil', 'base_fare' => 8000, 'per_km_fare' => 5000, 'min_fare' => 20000, 'commission_percent' => 18],
            ['service_type' => 'paket_makanan', 'label' => 'Kirim Paket & Makanan', 'base_fare' => 5000, 'per_km_fare' => 3000, 'min_fare' => 12000, 'commission_percent' => 20],
        ];
        foreach ($rows as $r) {
            static::firstOrCreate(['service_type' => $r['service_type']], $r);
        }
    }
}
