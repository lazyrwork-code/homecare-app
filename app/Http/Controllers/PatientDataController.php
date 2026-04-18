<?php

namespace App\Http\Controllers;

use App\Models\PatientData;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientDataController extends Controller
{
    /**
     * Duty: index patient data for user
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

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        $patientDataList = PatientData::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($data) {
                return $this->formatPatientData($data);
            });

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'patient_data' => $patientDataList,
            'total' => count($patientDataList),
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

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        if ($patientData->user_id !== $user->id) {
            return response()->json([
                'message' => 'Data pasien tidak ditemukan atau Anda tidak memiliki akses',
            ], 403);
        }

        $session->last_used_at = now();
        $session->save();

        return response()->json([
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
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date_format:Y-m-d'],
            'jenis_kelamin' => ['required', 'in:laki-laki,perempuan'],
            'hubungan_pasien' => ['required', 'string', 'max:100'],
            'catatan_umum' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama pasien harus diisi.',
            'nama.max' => 'Nama pasien terlalu panjang. Maksimal 255 karakter.',
            'tanggal_lahir.required' => 'Tanggal lahir harus diisi.',
            'tanggal_lahir.date_format' => 'Format tanggal lahir tidak valid. Gunakan format YYYY-MM-DD.',
            'jenis_kelamin.required' => 'Jenis kelamin harus dipilih.',
            'jenis_kelamin.in' => 'Jenis kelamin harus laki-laki atau perempuan.',
            'hubungan_pasien.required' => 'Hubungan pasien harus diisi.',
            'hubungan_pasien.max' => 'Hubungan pasien terlalu panjang. Maksimal 100 karakter.',
            'catatan_umum.max' => 'Catatan umum terlalu panjang. Maksimal 1000 karakter.',
        ]);

        $patientData = PatientData::create([
            'user_id' => $user->id,
            ...$validated,
        ]);

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Data pasien berhasil ditambahkan',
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
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function update(Request $request, PatientData $patientData): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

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
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroy(Request $request, PatientData $patientData): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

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

        $session->last_used_at = now();
        $session->save();

        return $this->success('Data pasien telah berhasil dihapus dari daftar.');
    }

    /**
     * Resolve user from authentication token.
     */
    private function resolveUserFromToken(Request $request)
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 401);
        }

        $token = substr($authorization, 7);

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        $user = $session->user;

        if (! $user) {
            return response()->json([
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        return [$user, $session];
    }

    /**
     * Format patient data for JSON response.
     */
    private function formatPatientData(PatientData $patientData): array
    {
        return [
            'id' => $patientData->id,
            'nama' => $patientData->nama,
            'tanggal_lahir' => $patientData->tanggal_lahir,
            'jenis_kelamin' => $patientData->jenis_kelamin,
            'hubungan_pasien' => $patientData->hubungan_pasien,
            'catatan_umum' => $patientData->catatan_umum,
            'created_at' => $patientData->created_at,
            'updated_at' => $patientData->updated_at,
        ];
    }
}
