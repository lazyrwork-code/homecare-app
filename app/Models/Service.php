<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'is_status_active',
        'photo',
        'is_active',
    ];

    // 1 layanan punya banyak opsi
    public function serviceOptions()
    {
        return $this->hasMany(ServiceOption::class);
    }

    // 1 layanan bisa dipilih banyak caregiver
    public function caregivers()
    {
        return $this->belongsToMany(User::class, 'caregiver_services', 'service_id', 'caregiver_id')
                    ->withPivot('is_active')
                    ->withTimestamps();
    }
}