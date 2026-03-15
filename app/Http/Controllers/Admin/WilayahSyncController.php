<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncWilayahJob;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WilayahSyncController extends Controller
{   
    use ApiResponse;

    public function sync(Request $request): JsonResponse
    {
        $only = $request->input('only', 'all');

        $valid = ['all', 'provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];

        if (!in_array($only, $valid)) {
            return $this->error('Opsi tidak valid. Gunakan: ' . implode(', ', $valid), status: 422);
        }

        SyncWilayahJob::dispatch($only);

        $label = $only === 'all' ? 'semua wilayah' : $only;

        return $this->success("Sync {$label} sedang berjalan di background.");
    }

    public function status(): JsonResponse
    {
        $keys = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];

        $status = collect($keys)->mapWithKeys(fn($key) => [
            $key => Cache::get("sync_wilayah_last_{$key}")
        ]);

        return $this->success('Status sync wilayah.', $status);
    }
}