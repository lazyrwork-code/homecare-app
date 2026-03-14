<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaregiverDocument extends Model
{
    protected $fillable = [
        'caregiver_profile_id',
        'name',
        'type',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    protected $appends = ['url'];

    public function caregiverProfile(): BelongsTo
    {
        return $this->belongsTo(CaregiverProfile::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }
}