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

            $data = $this->service->getProvinsi(
                codes: $codes,
                currentPage: (int) $request->query('current_page', 1),
                next: $request->query('next'),
                prev: $request->query('prev'),
            );

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function kabupaten(Request $request): JsonResponse
    {
        try {
            $provinceCodes = $request->query('province_codes')
                ? explode(',', $request->query('province_codes'))
                : [];

            $codes = $request->query('codes')
                ? explode(',', $request->query('codes'))
                : [];

            $data = $this->service->getKota(
                provinceCodes: $provinceCodes,
                codes: $codes,
                currentPage: (int) $request->query('current_page', 1),
                next: $request->query('next'),
                prev: $request->query('prev'),
            );

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function kecamatan(Request $request): JsonResponse
    {
        try {
            $cityCodes = $request->query('city_codes')
                ? explode(',', $request->query('city_codes'))
                : [];

            $codes = $request->query('codes')
                ? explode(',', $request->query('codes'))
                : [];

            $data = $this->service->getKecamatan(
                cityCodes: $cityCodes,
                codes: $codes,
                currentPage: (int) $request->query('current_page', 1),
                next: $request->query('next'),
                prev: $request->query('prev'),
            );

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function kelurahan(Request $request): JsonResponse
    {
        try {
            $districtCodes = $request->query('district_codes')
                ? explode(',', $request->query('district_codes'))
                : [];

            $codes = $request->query('codes')
                ? explode(',', $request->query('codes'))
                : [];

            $data = $this->service->getKelurahan(
                districtCodes: $districtCodes,
                codes: $codes,
                currentPage: (int) $request->query('current_page', 1),
                next: $request->query('next'),
                prev: $request->query('prev'),
            );

            return response()->json($data);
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