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
        'is_active',
    ];

    // Opsi ini milik layanan mana
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    // Opsi ini punya banyak harga khusus per caregiver
    public function caregiverPrices()
    {
        return $this->hasMany(CaregiverServicePrice::class);
    }
}