<?php

namespace App\Actions\Caregiver;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Str;

class CaregiverVerifyForgotPasswordOtpAction
{
    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type       = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($type, $identifier)->where('role', 'caregiver')->first();

        if (!$user) {
            return ['error' => 'Akun tidak ditemukan', 'status' => 404];
        }

        $record = PasswordResetOtp::where('user_id', $user->id)
            ->where('otp_code', $data['otp'])
            ->whereNull('used_at')
            ->whereNull('reset_token')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'OTP tidak valid atau sudah digunakan', 'status' => 422];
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