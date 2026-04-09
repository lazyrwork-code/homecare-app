<?php

namespace App\Actions\Pengguna;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PenggunaResetPasswordAction
{
    public function execute(array $data): array
    {
        $user = User::where('email', $data['email'])->first();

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

        return ['message' => 'Kata Sandi Berhasil Diubah'];
    }
}