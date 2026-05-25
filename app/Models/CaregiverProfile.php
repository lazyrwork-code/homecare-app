<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class CaregiverProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nik',
        'no_str',
        'start_working_date',
        'profile_photo_path',
        'ktp_photo_path',
        'description',
        'home_address',
        'work_address',
        'profession',
        'bidang_keahlian',
        'status',
    ];

    protected $casts = [
        'bidang_keahlian' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CaregiverDocument::class);
    }

    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    public function homeAddress()
    {
        return $this->belongsTo(Address::class, 'home_address');
    }

    public function workAddress()
    {
        return $this->belongsTo(Address::class, 'work_address');
    }

}