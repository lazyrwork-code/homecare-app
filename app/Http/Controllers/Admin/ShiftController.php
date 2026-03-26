<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shift\ShiftRequest;
use App\Http\Requests\Shift\UserShiftRequest;
use App\Http\Resources\ShiftResource;
use App\Http\Resources\UserShiftResource;
use App\Repositories\ShiftRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ShiftRepository $repository
    ) {}

    // ── Master Shift ──────────────────────────────────────────────────────

    public function index(): JsonResponse
    {
        $shifts = $this->repository->allShifts();

        return $this->success(
            'Daftar shift berhasil diambil.',
            ShiftResource::collection($shifts)
        );
    }

    public function store(ShiftRequest $request): JsonResponse
    {
        $shift = $this->repository->storeShift($request->validated());

        return $this->success(
            'Shift berhasil ditambahkan.',
            new ShiftResource($shift),
            201
        );
    }

    public function showById(int $id): JsonResponse
    {
        $shift = $this->repository->findShift($id);

        if (!$shift) {
            return $this->error('Shift tidak ditemukan.', status: 404);
        }

        return $this->success(
            'Detail shift berhasil diambil.',
            new ShiftResource($shift)
        );
    }

    public function updateById(ShiftRequest $request, int $id): JsonResponse
    {
        $shift = $this->repository->findShift($id);

        if (!$shift) {
            return $this->error('Shift tidak ditemukan.', status: 404);
        }

        $updated = $this->repository->updateShift($shift, $request->validated());

        return $this->success(
            'Shift berhasil diperbarui.',
            new ShiftResource($updated)
        );
    }

    public function destroyById(int $id): JsonResponse
    {
        $shift = $this->repository->findShift($id);

        if (!$shift) {
            return $this->error('Shift tidak ditemukan.', status: 404);
        }

        $this->repository->destroyShift($shift);

        return $this->success('Shift berhasil dihapus.');
    }

    // ── User Shift ────────────────────────────────────────────────────────

    public function userShiftIndex(Request $request): JsonResponse
    {
        $filters = $request->only([
            'date',
            'month',
            'year',
            'role',
            'status',
            'shift_id',
        ]);

        $userShifts = $this->repository->allUserShifts($filters);

        return $this->success(
            'Daftar penugasan shift berhasil diambil.',
            UserShiftResource::collection($userShifts)
        );
    }

    public function userShiftStore(UserShiftRequest $request): JsonResponse
    {
        // Double check konflik jadwal
        $conflict = $this->repository->hasShiftOnDate(
            $request->user_id,
            $request->date
        );

        if ($conflict) {
            return $this->error(
                'User ini sudah memiliki shift di tanggal tersebut.',
                status: 422
            );
        }

        $userShift = $this->repository->storeUserShift($request->validated());

        return $this->success(
            'Shift berhasil ditugaskan.',
            new UserShiftResource($userShift),
            201
        );
    }

    public function userShiftShow(int $id): JsonResponse
    {
        $userShift = $this->repository->findUserShift($id);

        if (!$userShift) {
            return $this->error('Penugasan shift tidak ditemukan.', status: 404);
        }

        return $this->success(
            'Detail penugasan shift berhasil diambil.',
            new UserShiftResource($userShift)
        );
    }

    public function userShiftUpdate(UserShiftRequest $request, int $id): JsonResponse
    {
        $userShift = $this->repository->findUserShift($id);

        if (!$userShift) {
            return $this->error('Penugasan shift tidak ditemukan.', status: 404);
        }

        // Cek konflik jadwal kalau tanggal atau user berubah
        if ($request->has('date') || $request->has('user_id')) {
            $userId = $request->user_id ?? $userShift->user_id;
            $date   = $request->date    ?? $userShift->date->format('Y-m-d');

            $conflict = $this->repository->hasShiftOnDate($userId, $date, $id);

            if ($conflict) {
                return $this->error(
                    'User ini sudah memiliki shift di tanggal tersebut.',
                    status: 422
                );
            }
        }

        $updated = $this->repository->updateUserShift($userShift, $request->validated());

        return $this->success(
            'Penugasan shift berhasil diperbarui.',
            new UserShiftResource($updated)
        );
    }

    public function userShiftDestroy(int $id): JsonResponse
    {
        $userShift = $this->repository->findUserShift($id);

        if (!$userShift) {
            return $this->error('Penugasan shift tidak ditemukan.', status: 404);
        }

        $this->repository->destroyUserShift($userShift);

        return $this->success('Penugasan shift berhasil dihapus.');
    }

    // ── Helper ────────────────────────────────────────────────────────────

    public function getAssignableUsers(): JsonResponse
    {
        $users = $this->repository->getAssignableUsers();

        return $this->success(
            'Daftar user tersedia berhasil diambil.',
            $users
        );
    }
}