<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class WhatsAppService
{
    protected string $url;

    public function __construct()
    {
        $this->url = rtrim(config('services.wa_gateway.url'), '/');
    }

    public function sendOtp(string $rawPhone, string $otp, string $name = 'Pengguna', int $expireMinutes = 10): bool
    {
        $phone   = $this->normalizePhone($rawPhone);
        $expiredAt = Carbon::now()->addMinutes($expireMinutes)->locale('id')->isoFormat('DD MMM YYYY, HH:mm') . ' WIB';

        $message = "*Verifikasi Akun Homecare-go*\n\n";
        $message .= "Halo, *{$name}*!\n\n";
        $message .= "Gunakan kode OTP berikut untuk verifikasi akun Anda:\n\n";
        $message .= "*{$otp}*\n\n";
        $message .= "Salin kode di atas dan masukkan di aplikasi.\n\n";
        $message .= "⏱ Berlaku hingga: *{$expiredAt}*\n";
        $message .= "⚠ Jangan berikan kode ini kepada siapapun.\n\n";
        $message .= "_Jika bukan Anda yang meminta, abaikan pesan ini._\n";
        $message .= "*Homecare-go SOMA*";

        if (empty($this->url)) {
            Log::info('WA Gateway URL belum dikonfigurasi, fallback ke log', [
                'to'  => $phone,
                'otp' => $otp,
            ]);
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'X-API-key' => config('services.wa_gateway.api_key'),
            ])->post("{$this->url}/send-message", [
                'number'  => $phone,
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info('OTP WA berhasil dikirim', ['to' => $phone]);
                return true;
            }

            Log::warning('OTP WA gagal dikirim', [
                'to'     => $phone,
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);

            return false;

        } catch (\Throwable $e) {
            Log::error('Gagal mengirim OTP WhatsApp', [
                'to'    => $phone,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', trim($phone));

        if (str_starts_with($phone, '62')) {
            $phone = substr($phone, 2);
        } elseif (str_starts_with($phone, '0')) {
            $phone = substr($phone, 1);
        }

        return $phone;
    }
}