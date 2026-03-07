<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaregiverServicePrice extends Model
{
    protected $fillable = [
        'caregiver_id',
        'service_option_id',
        'custom_price',
    ];

    // Harga ini milik caregiver mana
    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    // Harga ini untuk opsi layanan mana
    public function serviceOption()
    {
        return $this->belongsTo(ServiceOption::class);
    }
}