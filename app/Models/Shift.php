<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'is_overnight',
        'color',
        'is_active',
    ];

    protected $casts = [
        'is_overnight' => 'boolean',
        'is_active'    => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (self $shift) {
            $shift->is_overnight = $shift->start_time > $shift->end_time;
        });
    }

    public function userShifts(): HasMany
    {
        return $this->hasMany(UserShift::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}