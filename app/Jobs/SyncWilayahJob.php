<?php

namespace App\Jobs;

use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Provinsi;
use App\Services\SatuSehatService;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncWilayahJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries   = 3;

    public function __construct(public readonly string $only = 'all') {}

    public function handle(SatuSehatService $service): void
    {
        if (in_array($this->only, ['all', 'provinsi'])) {
            $this->syncProvinsi($service);
            Cache::forever('sync_wilayah_last_provinsi', now()->toDateTimeString());
        }

        if (in_array($this->only, ['all', 'kabupaten'])) {
            $this->dispatchKabupaten();
        }

        if (in_array($this->only, ['all', 'kecamatan'])) {
            $this->dispatchKecamatan();
        }

        if (in_array($this->only, ['all', 'kelurahan'])) {
            $this->dispatchKelurahan();
        }

        Log::info("SyncWilayahJob [{$this->only}] selesai dispatch.");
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

    private function dispatchKabupaten(): void
    {
        $jobs = Provinsi::all()
            ->map(fn($p) => new SyncKabupatenJob($p->code))
            ->toArray();

        Bus::batch($jobs)
            ->name('sync-kabupaten')
            ->allowFailures()
            ->finally(function (Batch $batch) {
                Cache::forever('sync_wilayah_last_kabupaten', now()->toDateTimeString());
                Log::info("Batch sync-kabupaten selesai. Gagal: {$batch->failedJobs}");
            })
            ->dispatch();
    }

    private function dispatchKecamatan(): void
    {
        $jobs = Kabupaten::all()
            ->map(fn($k) => new SyncKecamatanJob($k->code))
            ->toArray();

        Bus::batch($jobs)
            ->name('sync-kecamatan')
            ->allowFailures()
            ->finally(function (Batch $batch) {
                Cache::forever('sync_wilayah_last_kecamatan', now()->toDateTimeString());
                Log::info("Batch sync-kecamatan selesai. Gagal: {$batch->failedJobs}");
            })
            ->dispatch();
    }

    private function dispatchKelurahan(): void
    {
        $jobs = Kecamatan::all()
            ->map(fn($k) => new SyncKelurahanJob($k->code))
            ->toArray();

        Bus::batch($jobs)
            ->name('sync-kelurahan')
            ->allowFailures()
            ->finally(function (Batch $batch) {
                Cache::forever('sync_wilayah_last_kelurahan', now()->toDateTimeString());
                Log::info("Batch sync-kelurahan selesai. Gagal: {$batch->failedJobs}");
            })
            ->dispatch();
    }
}