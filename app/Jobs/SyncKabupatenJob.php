<?php

namespace App\Jobs;

use App\Models\Kabupaten;
use App\Services\SatuSehatService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncKabupatenJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public int $timeout = 60;
    public int $tries   = 3;

    public function __construct(public readonly string $provinsiCode) {}

    public function handle(SatuSehatService $service): void
    {
        if ($this->batch()->cancelled()) {
            return;
        }

        $next = null;
        do {
            $response = $service->getKota(provinceCodes: [$this->provinsiCode], next: $next);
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
    }
}