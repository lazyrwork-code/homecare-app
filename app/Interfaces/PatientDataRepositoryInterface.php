<?php

namespace App\Interfaces;

use App\Models\PatientData;
use Illuminate\Support\Collection;

interface PatientDataRepositoryInterface
{
    public function getAllByUser(int $userId): Collection;
    public function findByUser(int $id, int $userId): ?PatientData;
    public function isDuplicateNama(int $userId, string $nama, ?int $excludeId = null): bool;
    public function create(int $userId, array $data): PatientData;
    public function update(PatientData $patientData, array $data): PatientData;
    public function delete(PatientData $patientData): void;
}