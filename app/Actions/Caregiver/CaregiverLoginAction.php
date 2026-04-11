<?php

namespace App\Actions\Caregiver;

use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Http\Resources\CaregiverResource;

class CaregiverLoginAction
{
    public function execute(array $validated): array
    {
        $identifier = $validated['email'] ?? $validated['phone'] ?? null;

        $user = User::where(function ($query) use ($identifier) {
            $query->where('email', $identifier)
                ->orWhere('phone', $identifier);
        })->first();

        if (!$user) {
            return [
                'error'  => 'Email atau nomor HP yang kamu masukkan tidak ditemukan. Pastikan kamu sudah mendaftar sebagai perawat.',
                'status' => 401,
            ];
        }

        if ($user->role !== 'caregiver') {
            return [
                'error'  => 'Akun ini bukan akun perawat. Pastikan kamu login menggunakan akun yang didaftarkan sebagai perawat.',
                'status' => 401,
            ];
        }

        if (!Hash::check($validated['password'], $user->password)) {
            return [
                'error'  => 'Password yang kamu masukkan salah. Silakan coba lagi atau gunakan fitur lupa password.',
                'status' => 401,
            ];
        }

        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
            $user->save();
        }

        $profile = CaregiverProfile::where('user_id', $user->id)->first();

        if (!$profile) {
            return [
                'error'  => 'Data profil perawat tidak ditemukan. Silakan hubungi tim support.',
                'status' => 404,
            ];
        }

        if ($profile->status !== 'active') {
            return [
                'error'  => 'Akunmu belum aktif atau sedang dinonaktifkan. Silakan hubungi tim kami.',
                'status' => 403,
            ];
        }

        $token = Str::random(60);

        CaregiverSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        CaregiverSession::create([
            'id'           => $token,
            'user_id'      => $user->id,
            'expires_at'   => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return [
            'token'      => $token,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
            'caregiver'  => new CaregiverResource($profile),
        ];
    }
}