<?php

namespace App\Actions\Pengguna;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PenggunaResetPasswordAction
{
    public function execute(array $data): array
    {
        $status = Password::reset(
            $data,
            function ($user, $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return ['success' => true];
        }

        return [
            'error'  => 'Token reset password tidak valid atau kedaluwarsa',
            'status' => 422,
        ];
    }
}