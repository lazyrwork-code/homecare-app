<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisitNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'caregiver_id',
        'visit_date',
        'visit_time',
        'vital_signs',
        'assessment',
        'actions',
        'conclusion',
        'photo_path',
        'photo_original_name',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'vital_signs' => 'array',
            'assessment' => 'array',
            'actions' => 'array',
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
     * Get the medications for this visit note.
     */
    public function medications(): HasMany
    {
        return $this->hasMany(VisitNoteMedication::class);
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

    /**
     * Get vital signs as formatted array.
     */
    public function getVitalSignsFormatted(): array
    {
        $vitalSigns = $this->vital_signs ?? [];
        
        return [
            'tekanan_darah' => ($vitalSigns['blood_pressure_systolic'] ?? '') . '/' . ($vitalSigns['blood_pressure_diastolic'] ?? '') . ' mmHg',
            'suhu_tubuh' => ($vitalSigns['temperature'] ?? '') . ' °C',
            'detak_jantung' => ($vitalSigns['heart_rate'] ?? '') . ' bpm',
            'laju_pernapasan' => ($vitalSigns['respiratory_rate'] ?? '') . ' kali/menit',
            'saturasi_oksigen' => ($vitalSigns['sp_o2'] ?? '') . ' %',
            'skala_nyeri' => $vitalSigns['pain_scale'] ?? '',
        ];
    }

    /**
     * Get assessment as formatted array.
     */
    public function getAssessmentFormatted(): array
    {
        return $this->assessment ?? [];
    }

    /**
     * Get actions as formatted array.
     */
    public function getActionsFormatted(): array
    {
        return $this->actions ?? [];
    }
}
