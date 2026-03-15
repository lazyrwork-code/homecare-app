<?php

namespace App\Jobs;

use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Provinsi;
use App\Services\SatuSehatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class SyncWilayahJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600; // 1 jam, karena data banyak
    public int $tries   = 1;

    public function __construct(public readonly string $only = 'all') {}

    public function handle(SatuSehatService $service): void
    {
        if (in_array($this->only, ['all', 'provinsi'])) {
            $this->syncProvinsi($service);
        }

        if (in_array($this->only, ['all', 'kabupaten'])) {
            $this->syncKabupaten($service);
        }

        if (in_array($this->only, ['all', 'kecamatan'])) {
            $this->syncKecamatan($service);
        }

        if (in_array($this->only, ['all', 'kelurahan'])) {
            $this->syncKelurahan($service);
        }

        $keys = $this->only === 'all'
        ? ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan']
        : [$this->only];

        foreach ($keys as $key) {
            Cache::forever("sync_wilayah_last_{$key}", now()->toDateTimeString());
        }

        Log::info("Sync wilayah [{$this->only}] selesai.");
    }

    private function syncProvinsi(SatuSehatService $service): void
    {
        $next = null;
        do {
            $response = $service->getProvinsi(next: $next);
            $data     = $response['data'] ?? [];
            $next     = $response['meta']['cursors']['next'] ?? null;

            foreach ($data as $item) {
                Provinsi::updateOrCreate(
                    ['code' => $item['code']],
                    ['bps_code' => $item['bps_code'] ?? null, 'name' => $item['name']]
                );
            }
        } while (!empty($next));
    }

    private function syncKabupaten(SatuSehatService $service): void
    {
        Provinsi::all()->each(function ($provinsi) use ($service) {
            $next = null;
            do {
                $response = $service->getKota(provinceCodes: [$provinsi->code], next: $next);
                $data     = $response['data'] ?? [];
                $next     = $response['meta']['cursors']['next'] ?? null;

                foreach ($data as $item) {
                    Kabupaten::updateOrCreate(
                        ['code' => $item['code']],
                        [
                            'bps_code'      => $item['bps_code'] ?? null,
                            'name'          => $item['name'],
                            'provinsi_code' => $item['parent_code'],
                        ]
                    );
                }
            } while (!empty($next));
        });
    }

    private function syncKecamatan(SatuSehatService $service): void
    {
        Kabupaten::all()->each(function ($kabupaten) use ($service) {
            $next = null;
            do {
                $response = $service->getKecamatan(cityCodes: [$kabupaten->code], next: $next);
                $data     = $response['data'] ?? [];
                $next     = $response['meta']['cursors']['next'] ?? null;

                foreach ($data as $item) {
                    Kecamatan::updateOrCreate(
                        ['code' => $item['code']],
                        [
                            'bps_code'       => $item['bps_code'] ?? null,
                            'name'           => $item['name'],
                            'kabupaten_code' => $item['parent_code'],
                        ]
                    );
                }
            } while (!empty($next));
        });
    }

    private function syncKelurahan(SatuSehatService $service): void
    {
        Kecamatan::all()->each(function ($kecamatan) use ($service) {
            $next = null;
            do {
                $response = $service->getKelurahan(districtCodes: [$kecamatan->code], next: $next);
                $data     = $response['data'] ?? [];
                $next     = $response['meta']['cursors']['next'] ?? null;

                foreach ($data as $item) {
                    Kelurahan::updateOrCreate(
                        ['code' => $item['code']],
                        [
                            'bps_code'       => $item['bps_code'] ?? null,
                            'name'           => $item['name'],
                            'kecamatan_code' => $item['parent_code'],
                        ]
                    );
                }
            } while (!empty($next));
        });
    }
}