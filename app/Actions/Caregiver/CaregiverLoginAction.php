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
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::with('caregiverProfile')
            ->select(['id', 'email', 'phone', 'password', 'role'])
            ->where($field, $identifier)
            ->first();

        if (!$user) {
            return ['error' => 'Email atau nomor HP tidak ditemukan.', 'status' => 401];
        }

        if ($user->role !== 'caregiver') {
            return ['error' => 'Akun ini bukan akun perawat.', 'status' => 401];
        }

        if (!Hash::check($validated['password'], $user->password)) {
            return ['error' => 'Password salah.', 'status' => 401];
        }

        $profile = $user->caregiverProfile;

        if (!$profile) {
            return ['error' => 'Profil perawat tidak ditemukan.', 'status' => 404];
        }

        if ($profile->status !== 'active') {
            return ['error' => 'Akun belum aktif atau dinonaktifkan.', 'status' => 403];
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