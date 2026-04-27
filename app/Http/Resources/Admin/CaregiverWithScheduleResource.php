<?php

namespace App\Http\Resources\Admin;

use App\Models\CaregiverSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverWithScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $schedules  = $this->caregiverSchedules;
        $filterDay  = $request->filled('day') ? $request->day : CaregiverSchedule::dayFromCarbon(now()->dayOfWeek);

        // Hari aktif (hari yang punya minimal 1 shift aktif)
        $activeDays = $schedules->where('is_active', true)
            ->pluck('day')
            ->unique()
            ->values();

        // Shift untuk hari filter (hari ini atau hari yang dipilih admin)
        $shiftsForDay = $schedules
            ->where('day', $filterDay)
            ->where('is_active', true)
            ->map(fn($s) => [
                'id'         => $s->id,
                'start_time' => $s->start_time,
                'end_time'   => $s->end_time,
            ])
            ->values();

        // Status ketersediaan: tersedia jika ada shift aktif hari ini
        $todayDay    = CaregiverSchedule::dayFromCarbon(now()->dayOfWeek);
        $isAvailable = $schedules
            ->where('day', $todayDay)
            ->where('is_active', true)
            ->isNotEmpty();

       return [
            'id'         => $this->id,
            'name'       => $this->name,
            'photo_profile' => $this->caregiverProfile?->profile_photo_path        // ← tambah
                            ? asset('storage/' . $this->caregiverProfile->profile_photo_path)
                            : null,
            'profession' => $this->caregiverProfile?->profession,
            'district'   => $this->caregiverProfile?->workAddress?->district,
            'regions'    => $this->regions->map(fn($r) => [
                'id'   => $r->id,
                'name' => $r->name,
            ]),
            'active_days'    => $activeDays,
            'shifts_for_day' => $shiftsForDay,
            'filter_day'     => $filterDay,
            'is_available'   => $isAvailable,
            'status'         => $isAvailable ? 'Tersedia' : 'Tidak Tersedia',
        ];
    }
}