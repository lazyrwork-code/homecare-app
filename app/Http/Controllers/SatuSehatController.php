<?php

namespace App\Http\Controllers;

use App\Services\SatuSehatService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SatuSehatController extends Controller
{
    use ApiResponse;

    public function __construct(protected SatuSehatService $service) {}

    public function provinsi(Request $request): JsonResponse
    {
        try {
            $codes    = $request->query('codes') ? explode(',', $request->query('codes')) : [];
            $cacheKey = 'satusehat_provinsi_' . md5(implode(',', $codes));

            $data = Cache::remember($cacheKey, now()->addDays(7), function () use ($codes) {
                $allData = [];
                $next    = null;
                do {
                    $response = $this->service->getProvinsi(codes: $codes, currentPage: 1, next: $next);
                    $allData  = array_merge($allData, $response['data'] ?? []);
                    $next     = $response['meta']['cursors']['next'] ?? null;
                } while (!empty($next));
                return $allData;
            });

            return $this->success('Daftar provinsi berhasil diambil.', $data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), null, 500);
        }
    }

    public function kabupaten(Request $request, string $kodeProvinsi): JsonResponse
    {
        try {
            $cacheKey = 'satusehat_kabupaten_' . $kodeProvinsi;

            $data = Cache::remember($cacheKey, now()->addDays(7), function () use ($kodeProvinsi) {
                $allData = [];
                $next    = null;
                do {
                    $response = $this->service->getKota(provinceCodes: [$kodeProvinsi], currentPage: 1, next: $next);
                    $allData  = array_merge($allData, $response['data'] ?? []);
                    $next     = $response['meta']['cursors']['next'] ?? null;
                } while (!empty($next));
                return $allData;
            });

            return $this->success('Daftar kabupaten berhasil diambil.', $data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), null, 500);
        }
    }

    public function kecamatan(Request $request, string $kodeKabupaten): JsonResponse
    {
        try {
            $cacheKey = 'satusehat_kecamatan_' . $kodeKabupaten;

            $data = Cache::remember($cacheKey, now()->addDays(7), function () use ($kodeKabupaten) {
                $allData = [];
                $next    = null;
                do {
                    $response = $this->service->getKecamatan(cityCodes: [$kodeKabupaten], currentPage: 1, next: $next);
                    $allData  = array_merge($allData, $response['data'] ?? []);
                    $next     = $response['meta']['cursors']['next'] ?? null;
                } while (!empty($next));
                return $allData;
            });

            return $this->success('Daftar kecamatan berhasil diambil.', $data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), null, 500);
        }
    }

    public function kelurahan(Request $request, string $kodeKecamatan): JsonResponse
    {
        try {
            $cacheKey = 'satusehat_kelurahan_' . $kodeKecamatan;

            $data = Cache::remember($cacheKey, now()->addDays(7), function () use ($kodeKecamatan) {
                $allData = [];
                $next    = null;
                do {
                    $response = $this->service->getKelurahan(districtCodes: [$kodeKecamatan], currentPage: 1, next: $next);
                    $allData  = array_merge($allData, $response['data'] ?? []);
                    $next     = $response['meta']['cursors']['next'] ?? null;
                } while (!empty($next));
                return $allData;
            });

            return $this->success('Daftar kelurahan berhasil diambil.', $data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), null, 500);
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

            return $this->success('Daftar fasyankes berhasil diambil.', $data);
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), null, 500);
        }
    }
}