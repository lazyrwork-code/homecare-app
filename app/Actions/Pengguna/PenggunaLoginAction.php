<?php

namespace App\Actions\Pengguna;

use App\Models\User;
use App\Models\UserSession;
use App\Http\Resources\PenggunaResource;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class PenggunaLoginAction
{
    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'] ?? null;
        $type = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::select([
            'id', 'name', 'username', 'email', 'phone', 'password',
            'role', 'status', 'birth_place', 'birth_date', 'gender',
            'profile_photo_path', 'email_verified_at', 'phone_verified_at',
            'created_at'
        ])->where($type, $identifier)->first();

        if (!$user) {
            return [
                'error'  => 'Akun tidak ditemukan. Pastikan kamu sudah mendaftar sebelumnya.',
                'status' => 401,
            ];
        }

        if (!Hash::check($data['password'], $user->password)) {
            return [
                'error'  => 'Password yang kamu masukkan salah. Silakan coba lagi atau gunakan fitur lupa password.',
                'status' => 401,
            ];
        }

        $isVerified = $user->email_verified_at || $user->phone_verified_at;

        if (!$isVerified) {
            return [
                'error'  => 'Akunmu belum diverifikasi. Silakan verifikasi melalui email atau nomor HP terlebih dahulu.',
                'status' => 403,
            ];
        }

        if ($user->status && $user->status !== 'active') {
            return [
                'error'  => 'Akunmu belum aktif atau sedang dinonaktifkan. Silakan hubungi tim kami untuk informasi lebih lanjut.',
                'status' => 403,
            ];
        }

        $token = Str::random(60);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        UserSession::create([
            'id'           => $token,
            'user_id'      => $user->id,
            'expires_at'   => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return [
            'token'      => $token,
            'user'       => new PenggunaResource($user),
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
        ];
    }
}