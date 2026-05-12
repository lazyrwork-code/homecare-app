<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaregiverServicePrice extends Model
{
    protected $fillable = [
        'caregiver_id',
        'service_option_id',
        'custom_price',
        'is_active',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'custom_price' => 'float',
    ];

    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function serviceOption()
    {
        return $this->belongsTo(ServiceOption::class);
    }
}