<?php

namespace App\Actions\Caregiver;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CaregiverResetPasswordAction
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
            ->where('reset_token', $data['token'])
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'Token reset tidak valid atau sudah digunakan', 'status' => 422];
        }

        if ($record->expires_at->isPast()) {
            return ['error' => 'Token reset sudah kedaluwarsa', 'status' => 422];
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $record->update(['used_at' => now()]);

        return ['message' => 'Kata sandi berhasil diubah'];
    }
}