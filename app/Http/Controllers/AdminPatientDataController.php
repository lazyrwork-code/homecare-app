<?php

namespace App\Http\Controllers;

use App\Http\Requests\Patient\PatientDataRequest;
use App\Http\Resources\Patient\PatientDataResource;
use App\Interfaces\PatientDataRepositoryInterface;
use App\Models\User;
use App\Models\PatientData;
use Illuminate\Http\JsonResponse;

class AdminPatientDataController extends Controller
{
    public function __construct(
        protected PatientDataRepositoryInterface $patientDataRepository
    ) {}

    public function indexAll(): JsonResponse
    {
        $patientDataList = PatientData::with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => PatientDataResource::collection($patientDataList),
        ]);
    }

    public function index(int $userId): JsonResponse
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'User tidak ditemukan'], 404);
        }

        $patientDataList = $this->patientDataRepository->getAllByUser($userId);

        return response()->json([
            'success' => true,
            'data'    => PatientDataResource::collection($patientDataList),
            'total'   => $patientDataList->count(),
        ]);
    }

    public function show(PatientData $patientData): JsonResponse
    {
        $patientData->loadMissing('user'); // tambahkan ini
        
        return response()->json([
            'success' => true,
            'data'    => new PatientDataResource($patientData),
        ]);
    }

    public function store(PatientDataRequest $request, int $userId): JsonResponse
    {
        $user = User::find($userId);
        if (!$user) {
            return response()->json(['message' => 'User tidak ditemukan'], 404);
        }

        if ($this->patientDataRepository->isDuplicateNama($userId, $request->nama)) {
            return response()->json([
                'message' => 'Data tidak valid.',
                'errors'  => ['nama' => ['Nama pasien sudah terdaftar untuk pengguna ini.']]
            ], 422);
        }

        $patientData = $this->patientDataRepository->create($userId, $request->validated());
        $patientData->load('user');

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil ditambahkan',
            'data'    => new PatientDataResource($patientData),
        ], 201);
    }

    public function update(PatientDataRequest $request, PatientData $patientData): JsonResponse
    {
        if ($request->filled('nama') && $this->patientDataRepository->isDuplicateNama($patientData->user_id, $request->nama, $patientData->id)) {
            return response()->json([
                'message' => 'Data tidak valid.',
                'errors'  => ['nama' => ['Nama pasien sudah terdaftar untuk pengguna ini.']]
            ], 422);
        }

        $updated = $this->patientDataRepository->update($patientData, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diperbarui',
            'data'    => new PatientDataResource($updated),
        ]);
    }

    public function destroy(PatientData $patientData): JsonResponse
    {
        $this->patientDataRepository->delete($patientData);

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil dihapus',
        ]);
    }

    public function activate(PatientData $patientData): JsonResponse
    {
        $patientData->update(['status' => 'active']);

        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil diaktifkan',
            'data'    => new PatientDataResource($patientData),
        ]);
    }

    public function deactivate(PatientData $patientData): JsonResponse
    {
        $patientData->update(['status' => 'inactive']);

        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil dinonaktifkan',
            'data'    => new PatientDataResource($patientData),
        ]);
    }
}