<?php

namespace App\Actions\Pengguna;

use App\Models\UserSession;

class PenggunaLogoutAction
{
    public function execute(string $token): array
    {
        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return [
                'error'  => 'Sesi tidak valid atau sudah kedaluwarsa',
                'status' => 401,
            ];
        }

        $session->revoked_at = now();
        $session->save();

        return ['success' => true];
    }
}