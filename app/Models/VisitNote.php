<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'caregiver_id',
        'visit_date',
        'visit_time',
        'complaint',
        'examination_result',
        'photo_path',
        'photo_original_name',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }

    /**
     * Get the order that owns the visit note.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the caregiver that created the visit note.
     */
    public function caregiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    /**
     * Check if the visit note can still be edited (within 24 hours of order creation).
     */
    public function canEdit(): bool
    {
        if (!$this->order || !$this->order->created_at) {
            return false;
        }
        
        $createdAt = $this->order->created_at;
        $now = now();
        
        return $createdAt->diffInHours($now) < 24;
    }
}
