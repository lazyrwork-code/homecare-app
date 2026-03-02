<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function __construct(
        protected ?string $token = null,
        protected ?string $phoneId = null,
        protected ?bool $enabled = null,
        protected ?Client $http = null
    ) {
        $this->token = $this->token ?? env('WHATSAPP_TOKEN');
        $this->phoneId = $this->phoneId ?? env('WHATSAPP_PHONE_ID');
        $this->enabled = $this->enabled ?? filter_var(env('WHATSAPP_ENABLED', false), FILTER_VALIDATE_BOOL);
        $this->http = $this->http ?? new Client([
            'base_uri' => 'https://graph.facebook.com/',
            'timeout' => 10,
        ]);
    }

    public function sendOtp(string $rawPhone, string $otp): bool
    {
        $phone = $this->normalizePhone($rawPhone);
        $message = "Kode OTP verifikasi Anda: {$otp}. Berlaku 10 menit. Jangan bagikan kepada siapa pun.";

        if (!$this->enabled || empty($this->token) || empty($this->phoneId)) {
            Log::info('WhatsApp disabled or not configured, fallback to log OTP', [
                'to' => $phone,
                'otp' => $otp,
            ]);
            return true;
        }

        try {
            $endpoint = "v17.0/{$this->phoneId}/messages";
            $payload = [
                'messaging_product' => 'whatsapp',
                'to' => $phone,
                'type' => 'text',
                'text' => [
                    'body' => $message,
                ],
            ];

            $this->http->post($endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->token,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim OTP WhatsApp', [
                'to' => $phone,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function normalizePhone(string $phone): string
    {
        $p = preg_replace('/[^0-9+]/', '', trim($phone));
        if (str_starts_with($p, '+')) {
            $p = substr($p, 1);
        } elseif (str_starts_with($p, '0')) {
            $p = '62'.substr($p, 1);
        }
        return $p;
    }
}
