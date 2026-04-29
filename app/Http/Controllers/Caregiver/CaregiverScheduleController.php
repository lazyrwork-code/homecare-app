<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CaregiverScheduleRequest;
use App\Http\Resources\Admin\CaregiverScheduleDetailResource;
use App\Http\Resources\CaregiverScheduleResource;
use App\Interfaces\CaregiverScheduleRepositoryInterface;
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

    public function index(): JsonResponse
    {
        $caregiver = $this->repository->getOwnSchedule($this->caregiverId());

        return $this->success(
            'Jadwal berhasil diambil.',
            new CaregiverScheduleDetailResource($caregiver)
        );
    }

    public function store(CaregiverScheduleRequest $request): JsonResponse
    {
        $data   = $request->validated();
        $userId = $this->caregiverId();

        $result = $this->repository->storeForCaregiver($userId, $data);

        $created = $result['created'];
        $skipped = $result['skipped'];

        // Semua bentrok, tidak ada yang berhasil dibuat
        if (empty($created)) {
            return $this->error(
                'Semua shift bentrok dengan jadwal yang sudah ada.',
                status: 422
            );
        }

        // Sebagian bentrok
        $message = count($skipped)
            ? 'Beberapa shift tidak dapat ditambahkan karena bentrok.'
            : 'Shift berhasil ditambahkan.';

        return $this->success($message, [
            'created' => CaregiverScheduleResource::collection(collect($created)),
            'skipped' => $skipped,
        ], 201);
    }

    public function update(CaregiverScheduleRequest $request, int $scheduleId): JsonResponse
    {
        $userId   = $this->caregiverId();
        $schedule = CaregiverSchedule::where('user_id', $userId)->findOrFail($scheduleId);
        $data     = $request->validated();

        // Fallback ke nilai lama kalau tidak dikirim
        $startTime = $data['start_time'] ?? $schedule->start_time;
        $endTime   = $data['end_time']   ?? $schedule->end_time;

        if ($this->repository->hasOverlap($userId, $schedule->day, $startTime, $endTime, $scheduleId)) {
            return $this->error('Shift bentrok dengan jadwal yang sudah ada.', status: 422);
        }

        $updated = $this->repository->update($schedule, array_merge($data, [
            'day'        => $schedule->day,
            'start_time' => $startTime,
            'end_time'   => $endTime,
        ]));

        return $this->success('Shift berhasil diubah.', new CaregiverScheduleResource($updated));
    }

    public function destroy(int $scheduleId): JsonResponse
    {
        $schedule = CaregiverSchedule::where('user_id', $this->caregiverId())->findOrFail($scheduleId);
        $this->repository->destroy($schedule);

        return $this->success('Shift berhasil dihapus.');
    }

    public function toggleShift(Request $request, int $scheduleId): JsonResponse
    {
        $request->validate(['is_active' => 'required|boolean']);

        $schedule = CaregiverSchedule::where('user_id', $this->caregiverId())->findOrFail($scheduleId);
        $schedule->update(['is_active' => $request->is_active]);

        $status = $request->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return $this->success("Shift berhasil {$status}.", new CaregiverScheduleResource($schedule->fresh()));
    }

    public function toggleDay(Request $request, string $day): JsonResponse
    {
        if (!in_array($day, CaregiverSchedule::DAYS)) {
            return $this->error('Hari tidak valid.', status: 422);
        }

        $request->validate(['is_active' => 'required|boolean']);

        CaregiverSchedule::forUser($this->caregiverId())
            ->forDay($day)
            ->update(['is_active' => $request->is_active]);

        return $this->success("Semua shift hari {$day} berhasil diperbarui.");
    }

    public function toggleCaregiver(Request $request): JsonResponse
    {
        $request->validate(['is_active' => 'required|boolean']);

        CaregiverSchedule::forUser($this->caregiverId())
            ->update(['is_active' => $request->is_active]);

        return $this->success('Status jadwal caregiver berhasil diperbarui.');
    }

    private function caregiverId(): int
    {
        return request()->attributes->get('caregiver_user')->id;
    }
}