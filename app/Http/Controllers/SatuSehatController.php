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
use Illuminate\Support\Facades\Cache;

class SatuSehatController extends Controller
{
    use ApiResponse;

    public function __construct(protected SatuSehatService $service) {}

    public function provinsi(Request $request): JsonResponse
    {
        $data = Cache::remember('wilayah.provinsi', now()->addDays(7), function () {
            return Provinsi::orderBy('name')->get(['code', 'name']);
        });

        return $this->success('Daftar provinsi berhasil diambil.', $data);
    }

    public function kabupaten(Request $request, string $kodeProvinsi): JsonResponse
    {
        $data = Cache::remember("wilayah.kabupaten.{$kodeProvinsi}", now()->addDays(7), function () use ($kodeProvinsi) {
            return Kabupaten::where('provinsi_code', $kodeProvinsi)
                ->orderBy('name')
                ->get(['code', 'name', 'provinsi_code']);
        });

        return $this->success('Daftar kabupaten berhasil diambil.', $data);
    }

    public function kecamatan(Request $request, string $kodeKabupaten): JsonResponse
    {
        $data = Cache::remember("wilayah.kecamatan.{$kodeKabupaten}", now()->addDays(7), function () use ($kodeKabupaten) {
            return Kecamatan::where('kabupaten_code', $kodeKabupaten)
                ->orderBy('name')
                ->get(['code', 'name', 'kabupaten_code']);
        });

        return $this->success('Daftar kecamatan berhasil diambil.', $data);
    }

    public function kelurahan(Request $request, string $kodeKecamatan): JsonResponse
    {
        $data = Cache::remember("wilayah.kelurahan.{$kodeKecamatan}", now()->addDays(7), function () use ($kodeKecamatan) {
            return Kelurahan::where('kecamatan_code', $kodeKecamatan)
                ->orderBy('name')
                ->get(['code', 'name', 'kecamatan_code']);
        });

        return $this->success('Daftar kelurahan berhasil diambil.', $data);
    }

}