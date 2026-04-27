<?php

namespace App\Http\Resources\Admin;

use App\Models\CaregiverSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverScheduleDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $schedules = $this->caregiverSchedules;

        // Cek apakah caregiver punya minimal 1 shift aktif (status global)
        $hasActiveSchedule = $schedules->where('is_active', true)->isNotEmpty();

        // Grup per hari
        $scheduleByDay = collect(CaregiverSchedule::DAYS)->mapWithKeys(function ($day) use ($schedules) {
            $daySchedules = $schedules->where('day', $day);
            $hasActiveDay = $daySchedules->where('is_active', true)->isNotEmpty();

            return [
                $day => [
                    'day'       => $day,
                    'day_label' => CaregiverSchedule::DAY_LABELS[$day],
                    'is_active' => $hasActiveDay,
                    'shifts'    => $daySchedules->map(fn($s) => [
                        'id'         => $s->id,
                        'start_time' => $s->start_time,
                        'end_time'   => $s->end_time,
                        'is_active'  => $s->is_active,
                    ])->values(),
                ],
            ];
        });

        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'email'       => $this->email,
            'phone'       => $this->phone, 
            'status'      => $this->status, 
            'profile_photo_path' => $this->caregiverProfile?->profile_photo_path
                ? asset('storage/' . $this->caregiverProfile->profile_photo_path)
                : null,
            'profession'  => $this->caregiverProfile?->profession,
            'bidang_keahlian' => $this->caregiverProfile?->bidang_keahlian ?? [],
            'is_active'   => $hasActiveSchedule,
            'schedule'    => $scheduleByDay,
        ];
    }
}