<?php

namespace App\Services;

class GoogleTokenService
{
    public function verify(string $idToken): array
    {
        $raw = @file_get_contents(
            'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken)
        );

        if ($raw === false) {
            return ['error' => 'Token Google tidak valid', 'status' => 401];
        }

        $data = json_decode($raw, true);

        if (!is_array($data) || empty($data['email'])) {
            return ['error' => 'Token Google tidak valid', 'status' => 401];
        }

        $clientId = config('services.google.client_id');

        if ($clientId && ($data['aud'] ?? null) !== $clientId) {
            return ['error' => 'Token Google tidak cocok dengan aplikasi ini', 'status' => 401];
        }

        $emailVerified = $data['email_verified'] ?? null;

        if ($emailVerified !== 'true' && $emailVerified !== true) {
            return ['error' => 'Email Google belum terverifikasi', 'status' => 403];
        }

        return $data;
    }
}