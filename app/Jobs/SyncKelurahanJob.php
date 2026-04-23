<?php

namespace App\Jobs;

use App\Models\Kelurahan;
use App\Services\SatuSehatService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncKelurahanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 120;
    public int $tries   = 3;

    public function __construct(public readonly string $kecamatanCode) {}

    public function handle(SatuSehatService $service): void
    {
        if ($this->batch()->cancelled()) {
            return;
        }

        $next     = null;
        $attempts = 0;

        do {
            $response = $service->getKelurahan(districtCodes: [$this->kecamatanCode], next: $next);

            if (empty($response)) {
                $attempts++;
                if ($attempts >= 3) {
                    Log::warning("Skip kecamatan {$this->kecamatanCode} setelah 3x gagal.");
                    break;
                }
                sleep(2);
                continue;
            }

            $attempts = 0;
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

            usleep(200000);

        } while (!empty($next));
    }
}