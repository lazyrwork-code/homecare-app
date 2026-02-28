<?php

namespace App\Http\Controllers;

use App\Services\SatuSehatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SatuSehatController extends Controller
{
    public function __construct(protected SatuSehatService $service) {}

    /**
     * @OA\Get(
     *     path="/api/satusehat/provinsi",
     *     tags={"SatuSehat"},
     *     summary="Daftar provinsi (SatuSehat)",
     *     @OA\Parameter(name="codes", in="query", description="Daftar kode provinsi, dipisah koma", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function provinsi(Request $request): JsonResponse
    {
        try {
            $codes = $request->query('codes') ? explode(',', $request->query('codes')) : [];
            $allData = [];
            $next = null;

            do {
                $response = $this->service->getProvinsi(
                    codes: $codes,
                    currentPage: 1,
                    next: $next,
                );

                $allData = array_merge($allData, $response['data'] ?? []);
                $next = $response['meta']['cursors']['next'] ?? null; // 👈 fix ini

            } while (!empty($next));

            return response()->json([
                'status'  => 200,
                'error'   => false,
                'message' => 'success',
                'data'    => $allData,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/satusehat/kabupaten/{kodeProvinsi}",
     *     tags={"SatuSehat"},
     *     summary="Daftar kabupaten/kota berdasarkan kode provinsi",
     *     @OA\Parameter(name="kodeProvinsi", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function kabupaten(Request $request, string $kodeProvinsi): JsonResponse
    {
        try {
            $allData = [];
            $next = null;

            do {
                $response = $this->service->getKota(
                    provinceCodes: [$kodeProvinsi], // 👈 dari route param
                    currentPage: 1,
                    next: $next,
                );
                $allData = array_merge($allData, $response['data'] ?? []);
                $next = $response['meta']['cursors']['next'] ?? null;
            } while (!empty($next));

            return response()->json([
                'status' => 200, 'error' => false,
                'message' => 'success', 'data' => $allData,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/satusehat/kecamatan/{kodeKabupaten}",
     *     tags={"SatuSehat"},
     *     summary="Daftar kecamatan berdasarkan kode kabupaten/kota",
     *     @OA\Parameter(name="kodeKabupaten", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function kecamatan(Request $request, string $kodeKabupaten): JsonResponse
    {
        try {
            $allData = [];
            $next = null;

            do {
                $response = $this->service->getKecamatan(
                    cityCodes: [$kodeKabupaten], // 👈 dari route param
                    currentPage: 1,
                    next: $next,
                );
                $allData = array_merge($allData, $response['data'] ?? []);
                $next = $response['meta']['cursors']['next'] ?? null;
            } while (!empty($next));

            return response()->json([
                'status' => 200, 'error' => false,
                'message' => 'success', 'data' => $allData,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/satusehat/kelurahan/{kodeKecamatan}",
     *     tags={"SatuSehat"},
     *     summary="Daftar kelurahan berdasarkan kode kecamatan",
     *     @OA\Parameter(name="kodeKecamatan", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function kelurahan(Request $request, string $kodeKecamatan): JsonResponse
    {
        try {
            $allData = [];
            $next = null;

            do {
                $response = $this->service->getKelurahan(
                    districtCodes: [$kodeKecamatan], // 👈 dari route param
                    currentPage: 1,
                    next: $next,
                );
                $allData = array_merge($allData, $response['data'] ?? []);
                $next = $response['meta']['cursors']['next'] ?? null;
            } while (!empty($next));

            return response()->json([
                'status' => 200, 'error' => false,
                'message' => 'success', 'data' => $allData,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/satusehat/fasyankes",
     *     tags={"SatuSehat"},
     *     summary="Cari fasilitas layanan kesehatan",
     *     @OA\Parameter(name="keyword", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="jenis_sarana", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="kode_provinsi", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="kode_kabkota", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="kode_kecamatan", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="kode_satusehat", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="kode_sarana", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status_aktif", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="status_sarana", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="sumber_identifier", in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="lower_bound_updated_at", in="query", required=false, @OA\Schema(type="string", format="date-time")),
     *     @OA\Parameter(name="upper_bound_updated_at", in="query", required=false, @OA\Schema(type="string", format="date-time")),
     *     @OA\Parameter(name="limit", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function fasyankes(Request $request): JsonResponse
    {
        try {
            $filters = array_filter([
                'nama'                   => $request->query('keyword'),
                'jenis_sarana'           => $request->query('jenis_sarana'),
                'kode_provinsi'          => $request->query('kode_provinsi'),
                'kode_kabkota'           => $request->query('kode_kabkota'),
                'kode_kecamatan'         => $request->query('kode_kecamatan'),
                'kode_satusehat'         => $request->query('kode_satusehat'),
                'kode_sarana'            => $request->query('kode_sarana'),
                'status_aktif'           => $request->query('status_aktif'),
                'status_sarana'          => $request->query('status_sarana'),
                'sumber_identifier'      => $request->query('sumber_identifier'),
                'lower_bound_updated_at' => $request->query('lower_bound_updated_at'),
                'upper_bound_updated_at' => $request->query('upper_bound_updated_at'),
            ]);

            $data = $this->service->getFasyankes(
                filters: $filters,
                limit: (int) $request->query('limit', 10),
                page: (int) $request->query('page', 1),
            );

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
    
}
