<?php

namespace App\Http\Controllers;

use App\Models\PatientData;
use App\Models\UserSession;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientDataController extends Controller
{
    use ApiResponse;

    /**
     * @OA\Get(
     *     path="/api/pengguna/patient-data",
     *     tags={"User - Patient Data"},
     *     summary="Daftar data pasien milik user login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;

        $patientDataList = PatientData::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($data) => $this->formatPatientData($data));

        $this->touchSession($session);

        return $this->success('Daftar pasien berhasil diambil', [
            'patient_data' => $patientDataList,
            'total'        => count($patientDataList),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/patient-data/relationships",
     *     tags={"User - Patient Data"},
     *     summary="Daftar hubungan pasien yang tersedia",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function relationships(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;

        $this->touchSession($session);

        return $this->success('Daftar hubungan pasien berhasil diambil', [
            'relationships' => PatientData::HUBUNGAN_LIST,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/patient-data/{patientData}",
     *     tags={"User - Patient Data"},
     *     summary="Detail data pasien milik user login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="patientData", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function show(Request $request, PatientData $patientData): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;

        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
        }

        $this->touchSession($session);

        return $this->success('Detail pasien berhasil diambil', [
            'patient_data' => $this->formatPatientData($patientData),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/patient-data",
     *     tags={"User - Patient Data"},
     *     summary="Tambah data pasien",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"nama","tanggal_lahir","jenis_kelamin","hubungan_pasien"},
     *             @OA\Property(property="nama", type="string"),
     *             @OA\Property(property="tanggal_lahir", type="string", format="date"),
     *             @OA\Property(property="jenis_kelamin", type="string", enum={"laki-laki","perempuan"}),
     *             @OA\Property(property="hubungan_pasien", type="string"),
     *             @OA\Property(property="catatan_umum", type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;

        try {
            $validated = $request->validate([
                'nama' => [
                    'required', 'string', 'max:255',
                    Rule::unique('patient_data')->where(fn($query) =>
                        $query->where('user_id', $user->id)
                              ->whereRaw('LOWER(nama) = ?', [strtolower($request->nama)])
                    ),
                ],
                'tanggal_lahir'   => ['required', 'date_format:Y-m-d'],
                'jenis_kelamin'   => ['required', 'in:Laki-laki,Perempuan'],
                'hubungan_pasien' => ['required', 'string', Rule::in(PatientData::HUBUNGAN_LIST)],
                'catatan_umum'    => ['nullable', 'string', 'max:1000'],
            ], $this->validationMessages());
        } catch (ValidationException $e) {
            return $this->validationError(errors: $e->errors());
        }

        $patientData = PatientData::create([
            'user_id' => $user->id,
            'status'  => PatientData::STATUS_AKTIF,
            ...$validated,
        ]);

        $this->auditTrail($user->id, 'create', $patientData);
        $this->touchSession($session);

        return $this->success('Pasien Berhasil Ditambahkan', [
            'patient_data' => $this->formatPatientData($patientData),
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/pengguna/patient-data/{patientData}",
     *     tags={"User - Patient Data"},
     *     summary="Perbarui data pasien",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="patientData", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="nama", type="string"),
     *             @OA\Property(property="tanggal_lahir", type="string", format="date"),
     *             @OA\Property(property="jenis_kelamin", type="string", enum={"laki-laki","perempuan"}),
     *             @OA\Property(property="hubungan_pasien", type="string"),
     *             @OA\Property(property="catatan_umum", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=422, description="Validation Error")
     * )
     */
    public function update(Request $request, PatientData $patientData): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;
        
        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
            }
            
            try {
                $validated = $request->validate([
                    'nama' => [
                        'sometimes', 'string', 'max:255',
                        Rule::unique('patient_data')->where(fn($query) =>
                        $query->where('user_id', $user->id)
                        ->whereRaw('LOWER(nama) = ?', [strtolower($request->nama)])
                        )->ignore($patientData->id),
                    ],
                    'tanggal_lahir'   => ['sometimes', 'date_format:Y-m-d'],
                    'jenis_kelamin'   => ['sometimes', 'in:Laki-laki,Perempuan'],
                    'hubungan_pasien' => ['sometimes', 'string', Rule::in(PatientData::HUBUNGAN_LIST)],
                    'catatan_umum'    => ['sometimes', 'nullable', 'string', 'max:1000'],
                ], $this->validationMessages());
            } catch (ValidationException $e) {
                return $this->validationError(errors: $e->errors());
            }
                  
        $patientData->fill($validated)->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Data pasien berhasil diperbarui',
            'patient_data' => $this->formatPatientData($patientData),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/pengguna/patient-data/{patientData}",
     *     tags={"User - Patient Data"},
     *     summary="Hapus data pasien",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="patientData", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function destroy(Request $request, PatientData $patientData): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);
        if ($result instanceof JsonResponse) return $result;
        [$user, $session] = $result;

        if ($patientData->user_id !== $user->id) {
            return $this->error('Data pasien tidak ditemukan atau Anda tidak memiliki akses', status: 403);
        }

        // TODO: Saat tabel orders sudah ada, tambahkan pengecekan:
        // 1. Jika ada order AKTIF  → return $this->error('Pasien masih memiliki layanan aktif. Silakan selesaikan atau batalkan layanan terlebih dahulu sebelum menghapus data.', status: 422)
        // 2. Jika ada riwayat order → soft delete ($patientData->update(['status' => PatientData::STATUS_NONAKTIF]); $patientData->delete();)
        // 3. Jika tidak ada riwayat → hard delete ($patientData->forceDelete())

        $this->auditTrail($user->id, 'delete', $patientData);
        $patientData->delete();

        $this->touchSession($session);

        return $this->success('Data pasien telah berhasil dihapus dari daftar.');
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    private function resolveUserFromToken(Request $request): array|JsonResponse
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return $this->error('Token tidak ditemukan', status: 401);
        }

        $token = substr($authorization, 7);

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return $this->error('Sesi tidak valid atau sudah kedaluwarsa', status: 401);
        }

        $user = $session->user;

        if (! $user) {
            return $this->error('User tidak ditemukan', status: 404);
        }

        return [$user, $session];
    }

    private function touchSession(UserSession $session): void
    {
        $session->last_used_at = now();
        $session->save();
    }

    private function formatPatientData(PatientData $patientData): array
    {
        return [
            'id'              => $patientData->id,
            'nama'            => $patientData->nama,
            'tanggal_lahir'   => $patientData->tanggal_lahir,
            'jenis_kelamin'   => $patientData->jenis_kelamin,
            'hubungan_pasien' => $patientData->hubungan_pasien,
            'catatan_umum'    => $patientData->catatan_umum,
            'status'          => $patientData->status,
            'created_at'      => $patientData->created_at,
            'updated_at'      => $patientData->updated_at,
        ];
    }

    private function validationMessages(): array
    {
        return [
            'nama.required'             => 'Nama pasien harus diisi.',
            'nama.max'                  => 'Nama pasien terlalu panjang. Maksimal 255 karakter.',
            'nama.unique'               => 'Nama pasien sudah terdaftar pada akun Anda.',
            'tanggal_lahir.required'    => 'Tanggal lahir harus diisi.',
            'tanggal_lahir.date_format' => 'Format tanggal lahir tidak valid. Gunakan format YYYY-MM-DD.',
            'jenis_kelamin.required'    => 'Jenis kelamin harus dipilih.',
            'jenis_kelamin.in'          => 'Jenis kelamin harus laki-laki atau perempuan.',
            'hubungan_pasien.required'  => 'Hubungan pasien harus diisi.',
            'hubungan_pasien.in'        => 'Hubungan pasien tidak valid.',
            'catatan_umum.max'          => 'Catatan umum terlalu panjang. Maksimal 1000 karakter.',
        ];
    }

    private function auditTrail(int $userId, string $action, PatientData $patientData): void
    {
        // TODO: Sesuaikan dengan model AuditTrail yang dipakai di project ini
        // AuditTrail::create([
        //     'user_id'    => $userId,
        //     'action'     => $action,
        //     'model_type' => PatientData::class,
        //     'model_id'   => $patientData->id,
        //     'payload'    => $patientData->toArray(),
        //     'created_at' => now(),
        // ]);
    }
}