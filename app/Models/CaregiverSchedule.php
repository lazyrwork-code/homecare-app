<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaregiverSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'day',
        'start_time',
        'end_time',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'start_time' => 'string',
        'end_time'   => 'string',
    ];

    const DAYS = [
        'senin', 'selasa', 'rabu',
        'kamis', 'jumat', 'sabtu', 'minggu',
    ];

    const DAY_LABELS = [
        'senin'  => 'Senin',
        'selasa' => 'Selasa',
        'rabu'   => 'Rabu',
        'kamis'  => 'Kamis',
        'jumat'  => 'Jumat',
        'sabtu'  => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public static function dayFromCarbon(int $dayOfWeek): string
    {
        return match($dayOfWeek) {
            0 => 'minggu',
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
        };
    }

    // -------------------------
    // Relationships
    // -------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -------------------------
    // Scopes
    // -------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForDay(Builder $query, string $day): Builder
    {
        return $query->where('day', $day);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Shift yang mencakup rentang waktu tertentu
     * Digunakan saat matching order dengan jadwal caregiver
     */
    public function scopeCoveringTime(Builder $query, string $start, string $end): Builder
    {
        return $query->where('start_time', '<=', $start)
                     ->where('end_time', '>=', $end);
    }

    /**
     * Cek apakah ada shift lain yang overlap (untuk validasi duplikasi)
     */
    public function scopeOverlapping(Builder $query, string $start, string $end, ?int $excludeId = null): Builder
    {
        return $query->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                     ->where(function ($q) use ($start, $end) {
                         $q->whereBetween('start_time', [$start, $end])
                           ->orWhereBetween('end_time', [$start, $end])
                           ->orWhere(function ($q) use ($start, $end) {
                               $q->where('start_time', '<=', $start)
                                 ->where('end_time', '>=', $end);
                           });
                     });
    }

    // -------------------------
    // Helpers
    // -------------------------

    public function getDayLabelAttribute(): string
    {
        return self::DAY_LABELS[$this->day] ?? $this->day;
    }
}