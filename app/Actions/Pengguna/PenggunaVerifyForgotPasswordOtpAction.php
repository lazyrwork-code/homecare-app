<?php

namespace App\Actions\Pengguna;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Str;

class PenggunaVerifyForgotPasswordOtpAction
{
    public function execute(array $data): array
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            return ['error' => 'Akun tidak ditemukan', 'status' => 404];
        }

        $record = PasswordResetOtp::where('user_id', $user->id)
            ->where('otp_code', $data['otp'])
            ->whereNull('used_at')
            ->whereNull('reset_token') // belum pernah di-redeem
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'OTP tidak valid atau sudah digunakan', 'status' => 422];
        }

        if ($record->expires_at->isPast()) {
            return ['error' => 'OTP sudah kedaluwarsa', 'status' => 422];
        }

        // Buat reset_token, simpan ke record — OTP belum di-used_at dulu
        $resetToken = Str::random(64);
        $record->update(['reset_token' => $resetToken]);

        return [
            'message'     => 'OTP valid, silakan reset password',
            'reset_token' => $resetToken,
        ];
    }
}