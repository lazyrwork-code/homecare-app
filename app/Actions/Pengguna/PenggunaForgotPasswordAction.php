<?php

namespace App\Actions\Pengguna;

use Illuminate\Support\Facades\Password;

class PenggunaForgotPasswordAction
{
    public function execute(string $email): array
    {
        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT) {
            return ['success' => true];
        }

        return [
            'error'  => 'Gagal mengirim link reset password',
            'status' => 422,
        ];
    }
}