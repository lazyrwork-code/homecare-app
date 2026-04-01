<?php

namespace App\Actions\Caregiver;

use Illuminate\Support\Facades\Password;

class CaregiverForgotPasswordAction
{
    public function execute(string $email): array
    {
        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT) {
            return ['success' => true];
        }

        return [
            'error'  => 'Gagal mengirim link reset password.',
            'status' => 422,
        ];
    }
}