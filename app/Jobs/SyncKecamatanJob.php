<?php

namespace App\Jobs;

use App\Models\Kecamatan;
use App\Services\SatuSehatService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncKecamatanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 60;
    public int $tries   = 3;

    public function __construct(public readonly string $kabupatenCode) {}

    public function handle(SatuSehatService $service): void
    {
        if ($this->batch()->cancelled()) {
            return;
        }

        $next = null;
        do {
            $response = $service->getKecamatan(cityCodes: [$this->kabupatenCode], next: $next);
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
    }
}