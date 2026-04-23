<?php

namespace App\Repositories;

use App\Interfaces\PenggunaAuthRepositoryInterface;
use App\Models\EmailVerification;
use App\Models\PhoneVerification;
use App\Models\User;
use App\Models\UserSession;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenggunaAuthRepository implements PenggunaAuthRepositoryInterface
{
    // -------------------------------------------------------
    // Cari user berdasarkan email atau phone
    // -------------------------------------------------------

    public function findByEmailOrPhone(array $data): ?User
    {
        if (!empty($data['email'])) {
            return User::where('email', $data['email'])->first();
        }

        return User::where('phone', $data['phone'])->first();
    }

    // -------------------------------------------------------
    // Session management
    // -------------------------------------------------------

    public function revokeAllSessions(User $user): void
    {
        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function createSession(User $user): array
    {
        $token = Str::random(60);

        $this->revokeAllSessions($user);

        UserSession::create([
            'id'           => $token,
            'user_id'      => $user->id,
            'expires_at'   => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return [
            'token'      => $token,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
        ];
    }

    // -------------------------------------------------------
    // Verify OTP
    // -------------------------------------------------------

    public function verifyOtp(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type       = $this->detectIdentifierType($identifier);

        $user = match ($type) {
            'email' => User::where('email', $identifier)->first(),
            'phone' => User::where('phone', $identifier)->first(),
        };

        if (!$user) {
            return ['error' => 'Akun tidak ditemukan', 'status' => 404];
        }

        $model = $type === 'email' ? EmailVerification::class : PhoneVerification::class;

        return $this->verifyOtpRecord($user, $data['otp'], $model, $type);
    }

    private function verifyOtpRecord(User $user, string $otp, string $model, string $type): array
    {
        $record = $model::where('user_id', $user->id)
            ->where('otp_code', $otp)
            ->where('expires_at', '>', now()) // filter expired langsung di query
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'Kode OTP tidak valid, sudah digunakan, atau sudah kedaluwarsa', 'status' => 422];
        }

        $verifiedField = $type === 'email' ? 'email_verified_at' : 'phone_verified_at';

        DB::transaction(function () use ($user, $record, $verifiedField) {
            $record->update(['used_at' => now()]);
            if (!$user->{$verifiedField}) {
                $user->update([$verifiedField => now()]);
            }
        });

        return ['message' => 'Akun Anda telah aktif. Selamat datang di Homecare SOMA.'];
    }

    private function verifyEmailOtp(User $user, string $otp): array
    {
        $record = EmailVerification::where('user_id', $user->id)
            ->where('otp_code', $otp)
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'Kode OTP tidak valid atau sudah digunakan', 'status' => 422];
        }

        if ($record->expires_at->isPast()) {
            return ['error' => 'Kode OTP sudah kedaluwarsa', 'status' => 422];
        }

        DB::transaction(function () use ($user, $record) {
            $record->update(['used_at' => now()]);
            if (!$user->email_verified_at) {
                $user->update(['email_verified_at' => now()]);
            }
        });

        return ['message' => 'Akun Anda telah aktif. Selamat datang di Homecare SOMA.'];
    }

    private function verifyPhoneOtp(User $user, string $otp): array
    {
        $record = PhoneVerification::where('user_id', $user->id)
            ->where('otp_code', $otp)
            ->whereNull('used_at')
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['error' => 'Kode OTP tidak valid atau sudah digunakan', 'status' => 422];
        }

        if ($record->expires_at->isPast()) {
            return ['error' => 'Kode OTP sudah kedaluwarsa', 'status' => 422];
        }

        DB::transaction(function () use ($user, $record) {
            $record->update(['used_at' => now()]);
            if (!$user->phone_verified_at) {
                $user->update(['phone_verified_at' => now()]);
            }
        });

        return ['message' => 'Akun Anda telah aktif. Selamat datang di Homecare SOMA.'];
    }

    // -------------------------------------------------------
    // Reactivate
    // -------------------------------------------------------

    public function reactivate(array $data): array
    {
        $user = $this->findByEmailOrPhone($data);

        if (!$user) {
            return ['error' => 'Akun tidak ditemukan. Pastikan kamu sudah mendaftar sebelumnya.', 'status' => 401];
        }

        if ($user->role !== 'pengguna') {
            return ['error' => 'Akun ini bukan akun pengguna.', 'status' => 403];
        }

        if (!Hash::check($data['password'], $user->password)) {
            return ['error' => 'Password yang kamu masukkan salah.', 'status' => 401];
        }

        $isEmailBased = !empty($data['email']);

        if ($isEmailBased && !$user->email_verified_at) {
            return ['error' => 'Akunmu belum diverifikasi melalui email.', 'status' => 403];
        }

        if (!$isEmailBased && !$user->phone_verified_at) {
            return ['error' => 'Akunmu belum diverifikasi melalui nomor HP.', 'status' => 403];
        }

        if ($user->status !== 'active') {
            $user->update(['status' => 'active']);
        }

        $session = $this->createSession($user);

        return [
            'message' => 'Akun berhasil diaktifkan kembali',
            'user'    => $this->formatUser($user),
            ...$session,
        ];
    }

    // -------------------------------------------------------
    // Login with Google
    // -------------------------------------------------------

    public function loginWithGoogle(array $googleData): array
    {
        $deletedUser = User::onlyTrashed()
            ->where('email', $googleData['email'])
            ->first();

        if ($deletedUser) {
            return [
                'error'  => 'Akun dengan email ini telah dihapus oleh admin. Silakan hubungi administrator untuk informasi lebih lanjut.',
                'status' => 403,
            ];
        }

        $user = User::where('email', $googleData['email'])->first();

        if ($user) {
            if ($user->role && $user->role !== 'pengguna') {
                return [
                    'error'  => 'Akun ini terdaftar sebagai ' . $user->role . ', tidak dapat digunakan untuk login pengguna',
                    'status' => 403,
                ];
            }

            $user->fill([
                'name' => $user->name === 'Pengguna' || empty($user->name)
                    ? ($googleData['name'] ?? $user->name)
                    : $user->name,

                'profile_photo_path' => (empty($user->profile_photo_path) || $user->profile_photo_path === 'images/user/default.png')
                    ? ($googleData['picture'] ?? $user->profile_photo_path)
                    : $user->profile_photo_path,

                'email_verified_at' => $user->email_verified_at ?? now(),
                'role'              => $user->role ?? 'pengguna',

                'status'        => $user->status, 
                'auth_provider' => 'google'
            ])->save();

        } else {
            $roleId = Role::where('slug', 'user')->value('id');

            $user = User::create([
                'name'               => $googleData['name'] ?? 'Pengguna',
                'email'              => $googleData['email'],
                'role'               => 'pengguna',
                'status'             => 'active',
                'password'           => Hash::make(Str::random(32)),
                'email_verified_at'  => now(),
                'auth_provider'      => 'google',
                'profile_photo_path' => $googleData['picture'] ?? null,
                'role_id'            => $roleId,
            ]);
        }

        if ($user->status !== 'active') {
            return ['error' => 'Akun pengguna tidak aktif', 'status' => 403];
        }

        $session = $this->createSession($user);

        return [
            'user' => $this->formatUser($user),
            ...$session,
        ];
    }

    // -------------------------------------------------------
    // Helper
    // -------------------------------------------------------

    private function formatUser(User $user): array
    {
        return (new \App\Http\Resources\PenggunaResource($user))->toArray(request());
    }

    private function detectIdentifierType(string $identifier): string
    {
        return filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
    }
}