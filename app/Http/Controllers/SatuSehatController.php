<?php

namespace App\Http\Controllers;

use App\Services\SatuSehatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SatuSehatController extends Controller
{
    public function __construct(protected SatuSehatService $service) {}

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