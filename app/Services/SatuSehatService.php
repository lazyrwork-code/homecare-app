<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SatuSehatService
{
    protected string $baseUrl;
    protected string $authUrl;
    protected string $clientId;
    protected string $clientSecret;

    public function __construct()
    {
        $this->baseUrl      = (string) config('services.satusehat.base_url', '');
        $this->authUrl      = (string) config('services.satusehat.auth_url', '');
        $this->clientId     = (string) config('services.satusehat.client_id', '');
        $this->clientSecret = (string) config('services.satusehat.client_secret', '');
    }

    // -------------------------------------------------------------------------
    // Auth
    // -------------------------------------------------------------------------

    public function getAccessToken(): string
    {
        return Cache::remember('satusehat_token', 50 * 60, function () {
            $response = Http::asForm()->post("{$this->authUrl}/accesstoken?grant_type=client_credentials", [
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]);

            \Log::info('SatuSehat Auth Response', [
                'status' => $response->status(),
                'body'   => $response->json(),
            ]);

            if ($response->failed()) {
                throw new \Exception('Gagal mendapatkan access token SatuSehat: ' . $response->body());
            }

            return $response->json('access_token');
        });
    }

    // -------------------------------------------------------------------------
    // Master Kewilayahan - V2
    // Pagination menggunakan cursor: current_page, next, prev
    // -------------------------------------------------------------------------

    /**
     * Ambil daftar provinsi.
     *
     * @param  array       $codes        Opsional — filter by kode provinsi, e.g. ['11', '12']
     * @param  int         $currentPage
     * @param  string|null $next         Cursor next dari response sebelumnya
     * @param  string|null $prev         Cursor prev dari response sebelumnya
     */
    public function getProvinsi(
        array $codes = [],
        int $currentPage = 1,
        ?string $next = null,
        ?string $prev = null
    ): array {
        $params = ['current_page' => $currentPage];

        if (!empty($codes)) {
            $params['codes'] = implode(',', $codes);
        }
        if ($next !== null) {
            $params['next'] = $next;
        }
        if ($prev !== null) {
            $params['prev'] = $prev;
        }

        $response = Http::withToken($this->getAccessToken())
            ->get("{$this->baseUrl}/masterdata/v2/provinces", $params);

        if ($response->failed()) {
            Log::error('SatuSehat getProvinsi failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    /**
     * Ambil daftar kota/kabupaten.
     *
     * @param  array       $provinceCodes  Filter by kode provinsi, e.g. ['11', '12']
     * @param  array       $codes          Filter by kode kota, e.g. ['1103', '1104']
     * @param  int         $currentPage
     * @param  string|null $next
     * @param  string|null $prev
     */
    public function getKota(
        array $provinceCodes = [],
        array $codes = [],
        int $currentPage = 1,
        ?string $next = null,
        ?string $prev = null
    ): array {
        $params = ['current_page' => $currentPage];

        if (!empty($provinceCodes)) {
            $params['province_codes'] = implode(',', $provinceCodes);
        }
        if (!empty($codes)) {
            $params['codes'] = implode(',', $codes);
        }
        if ($next !== null) {
            $params['next'] = $next;
        }
        if ($prev !== null) {
            $params['prev'] = $prev;
        }

        $response = Http::withToken($this->getAccessToken())
            ->get("{$this->baseUrl}/masterdata/v2/cities", $params);

        if ($response->failed()) {
            Log::error('SatuSehat getKota failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    /**
     * Ambil daftar kecamatan.
     *
     * @param  array       $cityCodes  Filter by kode kota, e.g. ['1103', '1104']
     * @param  array       $codes      Filter by kode kecamatan
     * @param  int         $currentPage
     * @param  string|null $next
     * @param  string|null $prev
     */
    public function getKecamatan(
        array $cityCodes = [],
        array $codes = [],
        int $currentPage = 1,
        ?string $next = null,
        ?string $prev = null
    ): array {
        $params = ['current_page' => $currentPage];

        if (!empty($cityCodes)) {
            $params['city_codes'] = implode(',', $cityCodes);
        }
        if (!empty($codes)) {
            $params['codes'] = implode(',', $codes);
        }
        if ($next !== null) {
            $params['next'] = $next;
        }
        if ($prev !== null) {
            $params['prev'] = $prev;
        }

        $response = Http::withToken($this->getAccessToken())
            ->get("{$this->baseUrl}/masterdata/v2/districts", $params);

        if ($response->failed()) {
            Log::error('SatuSehat getKecamatan failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    /**
     * Ambil daftar kelurahan.
     *
     * @param  array       $districtCodes  Filter by kode kecamatan, e.g. ['110301', '110302']
     * @param  array       $codes          Filter by kode kelurahan
     * @param  int         $currentPage
     * @param  string|null $next
     * @param  string|null $prev
     */
    public function getKelurahan(
        array $districtCodes = [],
        array $codes = [],
        int $currentPage = 1,
        ?string $next = null,
        ?string $prev = null
    ): array {
        $params = ['current_page' => $currentPage];

        if (!empty($districtCodes)) {
            $params['district_codes'] = implode(',', $districtCodes);
        }
        if (!empty($codes)) {
            $params['codes'] = implode(',', $codes);
        }
        if ($next !== null) {
            $params['next'] = $next;
        }
        if ($prev !== null) {
            $params['prev'] = $prev;
        }

        $response = Http::withToken($this->getAccessToken())
            ->get("{$this->baseUrl}/masterdata/v2/sub-districts", $params);

        if ($response->failed()) {
            Log::error('SatuSehat getKelurahan failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    // -------------------------------------------------------------------------
    // Master Sarana Index - V1
    // -------------------------------------------------------------------------

    /**
     * Ambil daftar fasilitas/sarana kesehatan.
     *
     * @param  array $filters  Parameter opsional:
     *   - nama              : string
     *   - jenis_sarana      : string  (e.g. '138')
     *   - kode_provinsi     : string  (e.g. '35')
     *   - kode_kabkota      : string  (e.g. '3501')
     *   - kode_kecamatan    : string  (e.g. '350105')
     *   - kode_satusehat    : string
     *   - kode_sarana       : string
     *   - status_aktif      : string  ('true'/'false')
     *   - status_sarana     : string  (e.g. 'verified')
     *   - sumber_identifier : string
     *   - lower_bound_updated_at : string (Y-m-d)
     *   - upper_bound_updated_at : string (Y-m-d)
     * @param  int $limit
     * @param  int $page
     */
    public function getFasyankes(array $filters = [], int $limit = 10, int $page = 1): array
    {
        $params = array_merge(['limit' => $limit, 'page' => $page], $filters);

        $response = Http::withToken($this->getAccessToken())
            ->timeout(30)
            ->get("{$this->baseUrl}/masterdata/v1/mastersaranaindex/mastersarana", $params);

        if ($response->failed()) {
            Log::error('SatuSehat getFasyankes failed', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return [];
        }

        $data = $response->json('data') ?? [];

        // Flatten struktur nested jadi flat agar mudah dikonsumsi frontend
        return array_map(fn($item) => [
            'kode_satusehat' => $item['kode_satusehat'] ?? null,
            'nama'           => $item['nama'] ?? null,
            'alamat'         => $item['alamat'] ?? null,
            'jenis_sarana'   => $item['jenis_sarana']['nama'] ?? null,
            'provinsi'       => $item['provinsi']['nama'] ?? null,
            'kabkota'        => $item['kabkota']['nama'] ?? null,
            'kecamatan'      => $item['kecamatan']['nama'] ?? null,
            'status_aktif'   => $item['status_aktif'] ?? null,
            'status_sarana'  => $item['status_sarana'] ?? null,
        ], $data);
    }
}
