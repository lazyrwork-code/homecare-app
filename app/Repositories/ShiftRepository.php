<?php

namespace App\Repositories;

use App\Models\Shift;
use App\Models\User;
use App\Models\UserShift;
use Illuminate\Database\Eloquent\Collection;

class ShiftRepository
{
    // ── Master Shift ──────────────────────────────────────────────────────

    public function allShifts(): Collection
    {
        return Shift::orderBy('start_time')->get();
    }

    public function findShift(int $id): ?Shift
    {
        return Shift::find($id);
    }

    public function storeShift(array $validated): Shift
    {
        return Shift::create($validated);
    }

    public function updateShift(Shift $shift, array $validated): Shift
    {
        $shift->update($validated);

        return $shift->fresh();
    }

    public function destroyShift(Shift $shift): void
    {
        $shift->delete();
    }

    // ── User Shift ────────────────────────────────────────────────────────

    public function allUserShifts(array $filters = []): Collection
    {
        $query = UserShift::with(['user', 'shift']);

        if (!empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        if (!empty($filters['month']) && !empty($filters['year'])) {
            $query->whereMonth('date', $filters['month'])
                  ->whereYear('date', $filters['year']);
        }

        if (!empty($filters['role'])) {
            if ($filters['role'] === 'cs') {
                $query->cs();
            } elseif ($filters['role'] === 'caregiver') {
                $query->caregiver();
            }
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['shift_id'])) {
            $query->where('shift_id', $filters['shift_id']);
        }

        return $query->orderBy('date')->get();
    }

    public function findUserShift(int $id): ?UserShift
    {
        return UserShift::with(['user', 'shift'])->find($id);
    }

    public function storeUserShift(array $validated): UserShift
    {
        $userShift = UserShift::create($validated);

        return $userShift->load(['user', 'shift']);
    }

    public function updateUserShift(UserShift $userShift, array $validated): UserShift
    {
        $userShift->update($validated);

        return $userShift->fresh(['user', 'shift']);
    }

    public function destroyUserShift(UserShift $userShift): void
    {
        $userShift->delete();
    }

    // ── Helper ────────────────────────────────────────────────────────────

    // Ambil semua user yang bisa di-assign shift (CS + Caregiver)
    public function getAssignableUsers(): Collection
    {
        return User::assignable()
                   ->whereNull('deleted_at')
                   ->where('status', 'active')
                   ->orderBy('name')
                   ->get(['id', 'name', 'role', 'role_id']);
    }

    // Cek apakah user sudah punya shift di tanggal tertentu
    public function hasShiftOnDate(int $userId, string $date, ?int $excludeId = null): bool
    {
        $query = UserShift::where('user_id', $userId)
                          ->whereDate('date', $date);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}