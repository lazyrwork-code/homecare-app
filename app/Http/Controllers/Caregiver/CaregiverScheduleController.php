<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caregiver\CaregiverScheduleRequest;
use App\Http\Resources\Admin\CaregiverScheduleDetailResource;
use App\Http\Resources\CaregiverScheduleResource;
use App\Interfaces\CaregiverScheduleRepositoryInterface;
use App\Models\CaregiverSchedule;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class CaregiverScheduleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverScheduleRepositoryInterface $repository
    ) {}

    /**
     * Lihat jadwal sendiri
     * GET /caregiver/schedules
     */
    public function index(): JsonResponse
    {
        $caregiver = $this->repository->getOwnSchedule(auth()->id());

        return $this->success(
            'Jadwal berhasil diambil.',
            new CaregiverScheduleDetailResource($caregiver)
        );
    }

    /**
     * Tambah shift
     * POST /caregiver/schedules
     */
    public function store(CaregiverScheduleRequest $request): JsonResponse
    {
        $data   = $request->validated();
        $userId = auth()->id();

        if (empty($data['repeat_all'])) {
            if ($this->repository->hasOverlap($userId, $data['day'], $data['start_time'], $data['end_time'])) {
                return $this->error('Shift bentrok dengan jadwal yang sudah ada.', status: 422);
            }
        }

        $result = $this->repository->storeForCaregiver($userId, $data);

        return $this->success('Shift berhasil ditambahkan.', $result, 201);
    }

    /**
     * Ubah shift
     * PUT /caregiver/schedules/{scheduleId}
     */
    public function update(CaregiverScheduleRequest $request, int $scheduleId): JsonResponse
    {
        $userId   = auth()->id();
        $schedule = CaregiverSchedule::where('user_id', $userId)->findOrFail($scheduleId);
        $data     = $request->validated();

        if ($this->repository->hasOverlap($userId, $data['day'], $data['start_time'], $data['end_time'], $scheduleId)) {
            return $this->error('Shift bentrok dengan jadwal yang sudah ada.', status: 422);
        }

        $updated = $this->repository->update($schedule, $data);

        return $this->success('Shift berhasil diubah.', new CaregiverScheduleResource($updated));
    }

    /**
     * Hapus shift
     * DELETE /caregiver/schedules/{scheduleId}
     */
    public function destroy(int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', auth()->id())->findOrFail($scheduleId);

        $this->repository->destroy($schedule);

        return $this->success('Shift berhasil dihapus.');
    }

    /**
     * Toggle aktif/nonaktif shift tertentu
     * PATCH /caregiver/schedules/{scheduleId}/toggle
     */
    public function toggleShift(int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', auth()->id())->findOrFail($scheduleId);
        $updated  = $this->repository->toggleShift($schedule);
        $status   = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->success("Shift berhasil {$status}.", new CaregiverScheduleResource($updated));
    }

    /**
     * Toggle aktif/nonaktif semua shift di hari tertentu
     * PATCH /caregiver/schedules/days/{day}/toggle
     */
    public function toggleDay(string $day): JsonResponse
    {
        if (!in_array($day, CaregiverSchedule::DAYS)) {
            return $this->error('Hari tidak valid.', status: 422);
        }

        $this->repository->toggleDay(auth()->id(), $day);

        return $this->success("Semua shift hari {$day} berhasil diperbarui.");
    }
}