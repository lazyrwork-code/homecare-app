<?php

namespace App\Http\Controllers;

use App\Models\PatientData;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPatientDataController extends Controller
{
    /**
     * Get all patient data for a specific user.
     */
    public function index(Request $request, $userId): JsonResponse
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'User tidak ditemukan'], 404);
        }

        $patientDataList = PatientData::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($data) => $this->formatPatientData($data));

        return response()->json([
            'patient_data' => $patientDataList,
            'total' => count($patientDataList),
        ]);
    }

    /**
     * Get a specific patient data.
     */
    public function show(Request $request, PatientData $patientData): JsonResponse
    {
        return response()->json([
            'patient_data' => $this->formatPatientData($patientData),
        ]);
    }

    /**
     * Create new patient data for a specific user.
     */
    public function store(Request $request, $userId): JsonResponse
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'User tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'nama'             => ['required', 'string', 'max:255'],
            'tanggal_lahir'    => ['required', 'date_format:Y-m-d'],
            'jenis_kelamin'    => ['required', 'in:laki-laki,perempuan'],
            'hubungan_pasien'  => ['required', 'string', 'max:100'],
            'catatan_umum'     => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required'            => 'Nama pasien harus diisi.',
            'nama.max'                 => 'Nama pasien terlalu panjang. Maksimal 255 karakter.',
            'tanggal_lahir.required'   => 'Tanggal lahir harus diisi.',
            'tanggal_lahir.date_format'=> 'Format tanggal lahir tidak valid. Gunakan format YYYY-MM-DD.',
            'jenis_kelamin.required'   => 'Jenis kelamin harus dipilih.',
            'jenis_kelamin.in'         => 'Jenis kelamin harus laki-laki atau perempuan.',
            'hubungan_pasien.required' => 'Hubungan pasien harus diisi.',
            'hubungan_pasien.max'      => 'Hubungan pasien terlalu panjang. Maksimal 100 karakter.',
            'catatan_umum.max'         => 'Catatan umum terlalu panjang. Maksimal 1000 karakter.',
        ]);

        $patientData = PatientData::create([
            'user_id' => $userId,
            ...$validated,
        ]);

        return response()->json([
            'message'      => 'Data pasien berhasil ditambahkan',
            'patient_data' => $this->formatPatientData($patientData),
        ], 201);
    }

    /**
     * Update patient data.
     */
    public function update(Request $request, PatientData $patientData): JsonResponse
    {
        $validated = $request->validate([
            'nama'            => ['sometimes', 'string', 'max:255'],
            'tanggal_lahir'   => ['sometimes', 'date_format:Y-m-d'],
            'jenis_kelamin'   => ['sometimes', 'in:laki-laki,perempuan'],
            'hubungan_pasien' => ['sometimes', 'string', 'max:100'],
            'catatan_umum'    => ['sometimes', 'nullable', 'string', 'max:1000'],
        ], [
            'nama.max'                 => 'Nama pasien terlalu panjang. Maksimal 255 karakter.',
            'tanggal_lahir.date_format'=> 'Format tanggal lahir tidak valid. Gunakan format YYYY-MM-DD.',
            'jenis_kelamin.in'         => 'Jenis kelamin harus laki-laki atau perempuan.',
            'hubungan_pasien.max'      => 'Hubungan pasien terlalu panjang. Maksimal 100 karakter.',
            'catatan_umum.max'         => 'Catatan umum terlalu panjang. Maksimal 1000 karakter.',
        ]);

        $patientData->fill($validated);
        $patientData->save();

        return response()->json([
            'message'      => 'Data pasien berhasil diperbarui',
            'patient_data' => $this->formatPatientData($patientData),
        ]);
    }

    /**
     * Delete patient data.
     */
    public function destroy(Request $request, PatientData $patientData): JsonResponse
    {
        $patientData->delete();

        return response()->json([
            'message' => 'Data pasien berhasil dihapus',
        ]);
    }

    /**
     * Format patient data for JSON response.
     */

    private function formatPatientData(PatientData $patientData): array
    {
        return [
            'id'              => $patientData->id,
            'user_id'         => $patientData->user_id,
            'nama'            => $patientData->nama,
            'tanggal_lahir'     => $patientData->tanggal_lahir 
                                ? \Carbon\Carbon::parse($patientData->tanggal_lahir)->format('Y-m-d') 
                                : null,
            'jenis_kelamin'   => $patientData->jenis_kelamin,
            'hubungan_pasien' => $patientData->hubungan_pasien,
            'catatan_umum'    => $patientData->catatan_umum,
            'created_at'      => $patientData->created_at,
            'updated_at'      => $patientData->updated_at,
        ];
    }
}