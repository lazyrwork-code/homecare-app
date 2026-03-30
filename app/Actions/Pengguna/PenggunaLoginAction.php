<?php

namespace App\Actions\Pengguna;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\UserSession;

class PenggunaLoginAction
{
    public function execute(array $data): array
    {
        $user = null;
        if (!empty($data['email'])) {
            $user = User::where('email', $data['email'])->first();
        } else {
            $user = User::where('phone', $data['phone'])->first();
        }

        if (! $user) {
            return [
                'error' => 'Akun tidak ditemukan. Pastikan kamu sudah mendaftar sebelumnya.',
                'status' => 401
            ];
        }

        if (! Hash::check($data['password'], $user->password)) {
            return [
                'error' => 'Password yang kamu masukkan salah. Silakan coba lagi atau gunakan fitur lupa password.',
                'status' => 401
            ];
        }

        if (!empty($data['email'])) {
            if (! $user->email_verified_at) {
                return [
                    'error' => 'Akunmu belum diverifikasi melalui email.',
                    'status' => 403
                ];
            }
        } else {
            if (! $user->phone_verified_at) {
                return [
                    'error' => 'Akunmu belum diverifikasi melalui nomor HP.',
                    'status' => 403
                ];
            }
        }

        if ($user->status && $user->status !== 'active') {
            return [
                'error' => 'Akunmu belum aktif atau sedang dinonaktifkan. Silakan hubungi tim kami untuk informasi lebih lanjut.',
                'status' => 403
            ];
        }

        $token = Str::random(60);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        UserSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return [
            'token' => $token,
            'user' => $user,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
        ];
    }
}