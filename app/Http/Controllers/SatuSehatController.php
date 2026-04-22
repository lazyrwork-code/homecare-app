<?php

namespace App\Http\Controllers;

use App\Models\Provinsi;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Services\SatuSehatService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SatuSehatController extends Controller
{
    use ApiResponse;

    public function __construct(protected SatuSehatService $service) {}

    public function provinsi(Request $request): JsonResponse
    {
        $data = Provinsi::orderBy('name')->get(['code', 'name']);
        return $this->success('Daftar provinsi berhasil diambil.', $data);
    }

    public function kabupaten(Request $request, string $kodeProvinsi): JsonResponse
    {
        $data = Kabupaten::where('provinsi_code', $kodeProvinsi)
            ->orderBy('name')
            ->get(['code', 'name', 'provinsi_code']);

        return $this->success('Daftar kabupaten berhasil diambil.', $data);
    }

    public function kecamatan(Request $request, string $kodeKabupaten): JsonResponse
    {
        $data = Kecamatan::where('kabupaten_code', $kodeKabupaten)
            ->orderBy('name')
            ->get(['code', 'name', 'kabupaten_code']);

        return $this->success('Daftar kecamatan berhasil diambil.', $data);
    }

    public function kelurahan(Request $request, string $kodeKecamatan): JsonResponse
    {
        $data = Kelurahan::where('kecamatan_code', $kodeKecamatan)
            ->orderBy('name')
            ->get(['code', 'name', 'kecamatan_code']);

        return $this->success('Daftar kelurahan berhasil diambil.', $data);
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