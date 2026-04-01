<?php

namespace App\Actions\Caregiver;

use App\Models\CaregiverSession;

class CaregiverLogoutAction
{
    public function execute(string $token): array
    {
        $session = CaregiverSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$session) {
            return [
                'error'  => 'Sesi tidak valid atau sudah kedaluwarsa.',
                'status' => 401,
            ];
        }

        $session->revoked_at = now();
        $session->save();

        return ['success' => true];
    }
}