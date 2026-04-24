<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Http\Resources\Admin\CaregiverScheduleDetailResource;
use App\Http\Resources\Admin\CaregiverWithScheduleResource;
use App\Http\Resources\CaregiverScheduleResource;
use App\Interfaces\CaregiverScheduleRepositoryInterface;
use App\Http\Requests\Admin\CaregiverScheduleRequest;
use App\Models\CaregiverSchedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverScheduleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverScheduleRepositoryInterface $repository
    ) {}

    /**
     * Daftar jadwal semua caregiver
     * GET /admin/caregiver-schedules
     */
    public function index(Request $request): JsonResponse
    {
        $caregivers = $this->repository->all($request);

        return $this->success(
            'Daftar jadwal caregiver berhasil diambil.',
            CaregiverWithScheduleResource::collection($caregivers)->response()->getData(true)
        );
    }

    /**
     * Rekap jadwal (grid hari x jam)
     * GET /admin/caregiver-schedules/recap
     */
    public function recap(Request $request): JsonResponse
    {
        $request->validate([
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time'   => ['nullable', 'date_format:H:i', 'after:start_time'],
            'profession' => ['nullable', 'array'],
        ]);

        $recap = $this->repository->recap($request);

        return $this->success('Rekap jadwal berhasil diambil.', $recap);
    }

    /**
     * Detail jadwal 1 caregiver
     * GET /admin/caregiver-schedules/{userId}
     */
    public function show(int $userId): JsonResponse
    {
        $caregiver = $this->repository->findByCaregiver($userId);

        return $this->success(
            'Detail jadwal caregiver berhasil diambil.',
            new CaregiverScheduleDetailResource($caregiver)
        );
    }

    /**
     * Tambah shift caregiver
     * POST /admin/caregiver-schedules/{userId}
     */
    public function store(CaregiverScheduleRequest $request, int $userId): JsonResponse
    {
        $data = $request->validated();

        // Cek overlap
        if ($this->repository->hasOverlap($userId, $data['day'], $data['start_time'], $data['end_time'])) {
            return $this->error('Shift bentrok dengan jadwal yang sudah ada.', status: 422);
        }

        $schedule = $this->repository->store($userId, $data);

        return $this->success('Shift berhasil ditambahkan.', new CaregiverScheduleResource($schedule), 201);
    }

    /**
     * Ubah shift caregiver
     * PUT /admin/caregiver-schedules/{userId}/{scheduleId}
     */
    public function update(CaregiverScheduleRequest $request, int $userId, int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', $userId)
            ->findOrFail($scheduleId);

        $data = $request->validated();

        // Cek overlap (exclude shift yang sedang diubah)
        if ($this->repository->hasOverlap($userId, $data['day'], $data['start_time'], $data['end_time'], $scheduleId)) {
            return $this->error('Shift bentrok dengan jadwal yang sudah ada.', status: 422);
        }

        $updated = $this->repository->update($schedule, $data);

        return $this->success('Shift berhasil diubah.', new CaregiverScheduleResource($updated));
    }

    /**
     * Hapus shift caregiver
     * DELETE /admin/caregiver-schedules/{userId}/{scheduleId}
     */
    public function destroy(int $userId, int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', $userId)
            ->findOrFail($scheduleId);

        $this->repository->destroy($schedule);

        return $this->success('Shift berhasil dihapus.');
    }

    /**
     * Toggle aktif/nonaktif shift tertentu
     * PATCH /admin/caregiver-schedules/{userId}/shifts/{scheduleId}/toggle
     */
    public function toggleShift(int $userId, int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', $userId)
            ->findOrFail($scheduleId);

        $updated = $this->repository->toggleShift($schedule);

        $status = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->success("Shift berhasil {$status}.", new CaregiverScheduleResource($updated));
    }

    /**
     * Toggle aktif/nonaktif semua shift di hari tertentu
     * PATCH /admin/caregiver-schedules/{userId}/days/{day}/toggle
     */
    public function toggleDay(int $userId, string $day): JsonResponse
    {
        if (!in_array($day, CaregiverSchedule::DAYS)) {
            return $this->error('Hari tidak valid.', status: 422);
        }

        $this->repository->toggleDay($userId, $day);

        return $this->success("Semua shift hari {$day} berhasil diperbarui.");
    }

    /**
     * Toggle aktif/nonaktif semua jadwal caregiver
     * PATCH /admin/caregiver-schedules/{userId}/toggle
     */
    public function toggleCaregiver(int $userId): JsonResponse
    {
        $this->repository->toggleCaregiver($userId);

        return $this->success('Status jadwal caregiver berhasil diperbarui.');
    }
}