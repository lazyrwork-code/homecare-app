<?php

namespace App\Interfaces;

use App\Models\CaregiverSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

interface CaregiverScheduleRepositoryInterface
{
    // Daftar jadwal semua caregiver (admin)
    public function all(Request $request): LengthAwarePaginator;

    // Rekap jadwal (grid hari x jam)
    public function recap(Request $request): array;

    // Detail jadwal 1 caregiver
    public function findByCaregiver(int $userId): User;

    // Tambah shift
    public function store(int $userId, array $data): CaregiverSchedule;

    // Ubah shift
    public function update(CaregiverSchedule $schedule, array $data): CaregiverSchedule;

    // Hapus shift
    public function destroy(CaregiverSchedule $schedule): bool;

    // Toggle aktif/nonaktif: shift tertentu
    public function toggleShift(CaregiverSchedule $schedule): CaregiverSchedule;

    // Toggle aktif/nonaktif: semua shift di hari tertentu
    public function toggleDay(int $userId, string $day): void;

    // Toggle aktif/nonaktif: semua shift caregiver
    public function toggleCaregiver(int $userId): void;

    // Cek overlap shift
    public function hasOverlap(int $userId, string $day, string $startTime, string $endTime, ?int $excludeId = null): bool;
    public function getOwnSchedule(int $userId): User;
    public function storeForCaregiver(int $userId, array $data): array;
}