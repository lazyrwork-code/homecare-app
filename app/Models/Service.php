<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'type',          // tambah
        'description',
        'price',
        'order',         // tambah
        'is_active',
        'photo',
        // is_status_active → dihapus
    ];

    public function serviceOptions()
    {
        return $this->hasMany(ServiceOption::class);
    }

    public function caregivers()
    {
        return $this->belongsToMany(User::class, 'caregiver_services', 'service_id', 'caregiver_id')
                    ->withPivot('is_active')
                    ->withTimestamps();
    }
}