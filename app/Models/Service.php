<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'type',
        'description',
        'special_requirements',
        'duration',
        'duration_unit',
        'base_price',
        'price_unit',
        'order',
        'is_active',
        'photo',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'base_price' => 'float',
    ];

    public function serviceOptions()
    {
        return $this->hasMany(ServiceOption::class);
    }

    // Tambah custom_price di pivot
    public function caregivers()
    {
        return $this->belongsToMany(
            User::class,
            'caregiver_services',
            'service_id',
            'caregiver_id'
        )
        ->withPivot('is_active', 'custom_price')
        ->withTimestamps();
    }
}