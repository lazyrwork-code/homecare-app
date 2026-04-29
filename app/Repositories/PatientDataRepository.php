<?php

namespace App\Repositories;

use App\Models\PatientData;
use App\Interfaces\PatientDataRepositoryInterface;
use Illuminate\Support\Collection;

class PatientDataRepository implements PatientDataRepositoryInterface
{
    public function getAllByUser(int $userId): Collection
    {
        return PatientData::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function findByUser(int $id, int $userId): ?PatientData
    {
        return PatientData::where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    public function isDuplicateNama(int $userId, string $nama, ?int $excludeId = null): bool
    {
        return PatientData::where('user_id', $userId)
            ->whereRaw('LOWER(nama) = ?', [strtolower($nama)])
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->exists();
    }

    public function create(int $userId, array $data): PatientData
    {
        return PatientData::create([
            'user_id' => $userId,
            'status'  => PatientData::STATUS_AKTIF,
            ...$data,
        ]);
    }

    public function update(PatientData $patientData, array $data): PatientData
    {
        $patientData->fill($data)->save();
        return $patientData;
    }

    public function delete(PatientData $patientData): void
    {
        $patientData->delete();
    }
}