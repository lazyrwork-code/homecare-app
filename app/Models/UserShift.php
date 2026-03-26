<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserShift extends Model
{
    protected $fillable = [
        'user_id',
        'shift_id',
        'date',
        'status',
        'note',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_ACTIVE    = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_ABSENT    = 'absent';

    const STATUSES = [
        self::STATUS_SCHEDULED => 'Dijadwalkan',
        self::STATUS_ACTIVE    => 'Sedang Berjalan',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_ABSENT    => 'Tidak Hadir',
    ];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOnDate($query, string $date)
    {
        return $query->whereDate('date', $date);
    }

    public function scopeCs($query)
    {
        return $query->whereHas('user', fn($q) =>
            $q->where('role', 'cs')->where('role_id', 2)
        );
    }

    public function scopeCaregiver($query)
    {
        return $query->whereHas('user', fn($q) =>
            $q->where('role_id', 4)
        );
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}