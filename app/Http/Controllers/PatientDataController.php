<?php

namespace App\Http\Controllers;

use App\Http\Requests\Patient\PatientDataRequest;
use App\Http\Resources\Patient\PatientDataResource;
use App\Interfaces\PatientDataRepositoryInterface;
use App\Models\PatientData;
use App\Models\UserSession;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientDataController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PatientDataRepositoryInterface $repository
    ) {}

    public function index(Request $request): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);

        $list = $this->repository->getAllByUser($user->id);
        $this->touchSession($session);

        return $this->success('Daftar pasien berhasil diambil', [
            'patient_data' => PatientDataResource::collection($list),
            'total'        => $list->count(),
        ]);
    }

    public function relationships(Request $request): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);
        $this->touchSession($session);

        return $this->success('Daftar hubungan pasien berhasil diambil', [
            'relationships' => PatientData::HUBUNGAN_LIST,
        ]);
    }

    public function show(Request $request, PatientData $patientData): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);

        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
        }

        $this->touchSession($session);

        return $this->success('Detail pasien berhasil diambil', [
            'patient_data' => new PatientDataResource($patientData),
        ]);
    }

    public function store(PatientDataRequest $request): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);

        $request->attributes->set('user_id', $user->id);
        $request->validate($request->rules(), $request->messages());

        $patientData = $this->repository->create($user->id, $request->validated());
        $this->touchSession($session);

        return $this->success('Pasien berhasil ditambahkan', [
            'patient_data' => new PatientDataResource($patientData),
        ], 201);
    }

    public function update(PatientDataRequest $request, PatientData $patientData): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);

        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
        }

        $request->attributes->set('user_id', $user->id);
        $request->validate($request->rules(), $request->messages());

        $patientData = $this->repository->update($patientData, $request->validated());
        $this->touchSession($session);

        return $this->success('Perubahan berhasil disimpan', [
            'patient_data' => new PatientDataResource($patientData),
        ]);
    }

    public function destroy(Request $request, PatientData $patientData): JsonResponse
    {
        [$user, $session] = $this->authenticate($request);

        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
        }

        // TODO: Saat tabel orders sudah ada, tambahkan pengecekan:
        // 1. Ada order AKTIF  → error 422
        // 2. Ada riwayat order → soft delete
        // 3. Tidak ada riwayat → hard delete

        $this->repository->delete($patientData);
        $this->touchSession($session);

        return $this->success('Data pasien telah berhasil dihapus dari daftar.');
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    private function authenticate(Request $request): array
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            abort(response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan',
            ], 401));
        }

        $token = substr($authorization, 7);

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            abort(response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401));
        }

        $user = $session->user;

        if (! $user) {
            abort(response()->json([
                'success' => false,
                'message' => 'User tidak ditemukan',
            ], 404));
        }

        return [$user, $session];
    }

    private function touchSession(UserSession $session): void
    {
        $session->last_used_at = now();
        $session->save();
    }
}