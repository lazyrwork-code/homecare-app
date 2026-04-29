<?php

namespace App\Repositories;

use App\Interfaces\CaregiverScheduleRepositoryInterface;
use App\Models\CaregiverSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CaregiverScheduleRepository implements CaregiverScheduleRepositoryInterface
{
    /**
     * Daftar jadwal semua caregiver (admin)
     */
    public function all(Request $request): LengthAwarePaginator
    {
        $query = User::caregiver()
            ->whereIn('status', ['active', 'pending'])
            ->with([
                'caregiverProfile:user_id,profession,work_address,profile_photo_path',
                'caregiverProfile.workAddress:id,district',
                'caregiverSchedules',
                'regions:id,name',
            ]);

        // Search by nama
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter nama caregiver (multi select)
        if ($request->filled('user_id')) {
            $query->whereIn('id', (array) $request->user_id);
        }

        // Filter profesi (multiple select)
        if ($request->filled('profession')) {
            $query->whereHas('caregiverProfile', fn($q) =>
                $q->whereIn('profession', (array) $request->profession)
            );
        }

        // Filter hari aktif (single select)
        if ($request->filled('day')) {
            $query->whereHas('caregiverSchedules', fn($q) =>
                $q->active()->where('day', $request->day)
            );
        }

        // Filter status ketersediaan (single select)
        // Tersedia = punya shift aktif hari ini
        if ($request->filled('availability')) {
            $today = CaregiverSchedule::dayFromCarbon(now()->dayOfWeek);
            if ($request->availability === 'available') {
                $query->whereHas('caregiverSchedules', fn($q) =>
                    $q->active()->where('day', $today)
                );
            } else {
                $query->whereDoesntHave('caregiverSchedules', fn($q) =>
                    $q->active()->where('day', $today)
                );
            }
        }

        // Filter kecamatan (multiple select)
        if ($request->filled('region_id')) {
            $query->whereHas('regions', fn($q) =>
                $q->whereIn('regions.id', (array) $request->region_id)
            );
        }

        return $query->paginate($request->per_page ?? 15);
    }

    /**
     * Rekap jadwal dalam bentuk grid hari x jam
     */
    public function recap(Request $request): array
    {
        $days = CaregiverSchedule::DAYS;

        // Generate time slots per jam (00:00 - 23:00)
        $slots = [];
        for ($h = 0; $h < 24; $h++) {
            $slots[] = sprintf('%02d:00', $h);
        }

        // Filter jam (rentang waktu)
        $startFilter = $request->filled('start_time') ? $request->start_time : '00:00';
        $endFilter   = $request->filled('end_time')   ? $request->end_time   : '23:00';

        // Filter profesi
        $professions = $request->filled('profession') ? (array) $request->profession : null;

        $result = [];

        foreach ($days as $day) {
            $result[$day] = [];

            foreach ($slots as $slot) {
                // Skip slot di luar filter jam
                if ($slot < $startFilter || $slot > $endFilter) {
                    continue;
                }

                $slotEnd = sprintf('%02d:00', (int) substr($slot, 0, 2) + 1);

                $query = CaregiverSchedule::with([
                        'user:id,name',
                        'user.caregiverProfile:user_id,profession,work_address',
                        'user.caregiverProfile.workAddress:id,district',
                    ])
                    ->active()
                    ->forDay($day)
                    ->coveringTime($slot, $slotEnd)
                    ->whereHas('user', fn($q) =>
                        $q->caregiver()->where('status', 'active')
                    );

                if ($professions) {
                    $query->whereHas('user.caregiverProfile', fn($q) =>
                        $q->whereIn('profession', $professions)
                    );
                }

                $schedules = $query->get();
                $count     = $schedules->count();

                $result[$day][$slot] = [
                    'slot'       => $slot . '–' . $slotEnd,
                    'count'      => $count,
                    'status'     => match(true) {
                        $count >= 3 => 'available',
                        $count > 0  => 'limited',
                        default     => 'empty',
                    },
                    'caregivers' => $schedules->map(fn($s) => [
                        'id'         => $s->user->id,
                        'name'       => $s->user->name,
                        'profession' => $s->user->caregiverProfile?->profession,
                        'region'     => $s->user->caregiverProfile?->workAddress?->district ?? '—',
                    ]),
                ];
            }
        }

        return $result;
    }

    /**
     * Detail jadwal 1 caregiver
     */
    public function findByCaregiver(int $userId): User
    {
        return User::caregiver()
            ->with([
                'caregiverProfile:user_id,profession,status,bidang_keahlian,profile_photo_path',
                'caregiverSchedules' => fn($q) => $q->orderBy('day')->orderBy('start_time'),
            ])
            ->findOrFail($userId);
    }

    /**
     * Tambah shift
     */
    public function store(int $userId, array $data): CaregiverSchedule
    {
        return CaregiverSchedule::create([
            'user_id'    => $userId,
            'day'        => $data['day'],
            'start_time' => $data['start_time'],
            'end_time'   => $data['end_time'],
            'is_active'  => true,
        ]);
    }

    /**
     * Ubah shift
     */
    public function update(CaregiverSchedule $schedule, array $data): CaregiverSchedule
    {
        $schedule->update([
            'day'        => $data['day'],
            'start_time' => $data['start_time'],
            'end_time'   => $data['end_time'],
        ]);

        return $schedule->fresh();
    }

    /**
     * Hapus shift
     */
    public function destroy(CaregiverSchedule $schedule): bool
    {
        return $schedule->delete();
    }

    /**
     * Toggle aktif/nonaktif shift tertentu
     */
    public function toggleShift(CaregiverSchedule $schedule): CaregiverSchedule
    {
        $schedule->update(['is_active' => !$schedule->is_active]);

        return $schedule->fresh();
    }

    /**
     * Toggle aktif/nonaktif semua shift di hari tertentu
     */
    public function toggleDay(int $userId, string $day): void
    {
        $hasActive = CaregiverSchedule::forUser($userId)
            ->forDay($day)
            ->active()
            ->exists();

        CaregiverSchedule::forUser($userId)
            ->forDay($day)
            ->update(['is_active' => !$hasActive]);
    }

    /**
     * Toggle aktif/nonaktif semua jadwal caregiver
     */
    public function toggleCaregiver(int $userId): void
    {
        $hasActive = CaregiverSchedule::forUser($userId)
            ->active()
            ->exists();

        CaregiverSchedule::forUser($userId)
            ->update(['is_active' => !$hasActive]);
    }

    /**
     * Cek overlap shift
     */
    public function hasOverlap(int $userId, string $day, string $startTime, string $endTime, ?int $excludeId = null): bool
    {
        return CaregiverSchedule::forUser($userId)
            ->forDay($day)
            ->overlapping($startTime, $endTime, $excludeId)
            ->exists();
    }

    public function getOwnSchedule(int $userId): User
    {
        return User::caregiver()
            ->with([
                'caregiverProfile:user_id,profession,status,bidang_keahlian',
                'caregiverSchedules' => fn($q) => $q->orderBy('day')->orderBy('start_time'),
            ])
            ->findOrFail($userId);
    }

    public function storeForCaregiver(int $userId, array $data): array
    {
        $days    = $data['days'] ?? [$data['day']];
        $results = [];
        $errors  = [];

        foreach ($days as $day) {
            if ($this->hasOverlap($userId, $day, $data['start_time'], $data['end_time'])) {
                $errors[] = $day;
                continue;
            }

            $results[] = $this->store($userId, array_merge($data, ['day' => $day]));
        }

        return [
            'created' => $results,
            'skipped' => $errors,
        ];
    }

}