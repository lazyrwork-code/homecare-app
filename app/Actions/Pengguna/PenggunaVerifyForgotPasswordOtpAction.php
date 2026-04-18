<?php

namespace App\Actions\Pengguna;

use App\Models\PasswordResetOtp;
use Illuminate\Support\Str;

class PenggunaVerifyForgotPasswordOtpAction
{
    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type       = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $record = PasswordResetOtp::whereHas('user', fn($q) => $q->where($type, $identifier))
            ->where('otp_code', $data['otp'])
            ->whereNull('used_at')
            ->whereNull('reset_token')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'Akun tidak ditemukan atau OTP tidak valid', 'status' => 422];
        }

        if ($record->expires_at->isPast()) {
            return ['error' => 'OTP sudah kedaluwarsa', 'status' => 422];
        }

        $resetToken = Str::random(64);
        $record->update([
            'reset_token' => $resetToken,
            'expires_at'  => now()->addMinutes(10),
        ]);

        return [
            'message'     => 'OTP valid, silakan reset password. Token ini berlaku 10 menit.',
            'reset_token' => $resetToken,
        ];
    }
}