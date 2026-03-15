<?php

namespace App\Console\Commands;

use App\Models\Provinsi;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Services\SatuSehatService;
use Illuminate\Console\Command;

class SyncWilayah extends Command
{
    protected $signature   = 'wilayah:sync {--only=all : provinsi|kabupaten|kecamatan|kelurahan|all}';
    protected $description = 'Sync data wilayah dari SatuSehat ke database lokal';

    public function __construct(private readonly SatuSehatService $service)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $only = $this->option('only');

        if (in_array($only, ['all', 'provinsi'])) {
            $this->syncProvinsi();
        }

        if (in_array($only, ['all', 'kabupaten'])) {
            $this->syncKabupaten();
        }

        if (in_array($only, ['all', 'kecamatan'])) {
            $this->syncKecamatan();
        }

        if (in_array($only, ['all', 'kelurahan'])) {
            $this->syncKelurahan();
        }

        $this->info('✅ Sync wilayah selesai!');
    }

    private function syncProvinsi(): void
    {
        $this->info('Syncing provinsi...');
        $next = null;

        do {
            $response = $this->service->getProvinsi(next: $next);
            $data     = $response['data'] ?? [];
            $next     = $response['meta']['cursors']['next'] ?? null;

            foreach ($data as $item) {
                Provinsi::updateOrCreate(
                    ['code' => $item['code']],
                    [
                        'bps_code' => $item['bps_code'] ?? null,
                        'name'     => $item['name'],
                    ]
                );
            }

            $this->line('  → ' . count($data) . ' provinsi diproses');
        } while (!empty($next));
    }

    private function syncKabupaten(): void
    {
        $this->info('Syncing kabupaten...');

        $provinsiList = Provinsi::all();

        foreach ($provinsiList as $provinsi) {
            $next = null;

            do {
                $response = $this->service->getKota(provinceCodes: [$provinsi->code], next: $next);
                $data     = $response['data'] ?? [];
                $next     = $response['meta']['cursors']['next'] ?? null;

                foreach ($data as $item) {
                    Kabupaten::updateOrCreate(
                        ['code' => $item['code']],
                        [
                            'bps_code'      => $item['bps_code'] ?? null,
                            'name'          => $item['name'],
                            'province_code' => $item['parent_code'],
                        ]
                    );
                }

                $this->line("  → {$provinsi->name}: " . count($data) . ' kabupaten diproses');
            } while (!empty($next));
        }
    }

    private function syncKecamatan(): void
    {
        $this->info('Syncing kecamatan...');

        $kabupatenList = Kabupaten::all();

        foreach ($kabupatenList as $kabupaten) {
            $next = null;

            do {
                $response = $this->service->getKecamatan(cityCodes: [$kabupaten->code], next: $next);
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

            $this->line("  → {$kabupaten->name} selesai");
        }
    }

    private function syncKelurahan(): void
    {
        $this->info('Syncing kelurahan...');

        $kecamatanList = Kecamatan::all();

        foreach ($kecamatanList as $kecamatan) {
            $next = null;

            do {
                $response = $this->service->getKelurahan(districtCodes: [$kecamatan->code], next: $next);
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

            $this->line("  → {$kecamatan->name} selesai");
        }
    }
}