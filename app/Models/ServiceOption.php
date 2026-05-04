<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOption extends Model
{
    protected $fillable = [
        'service_id',
        'option_name',
        'type',
        'duration',
        'duration_unit',
        'base_price',
        'price_unit',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'base_price' => 'float',
        'duration'   => 'string',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function caregiverPrices()
    {
        return $this->hasMany(CaregiverServicePrice::class);
    }
}