<?php

namespace App\Actions\Pengguna;

use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PenggunaRegisterAction
{
    public function execute(array $data): array
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $byEmail = !empty($data['email']);
        $user = DB::transaction(function () use ($data, $otpCode, $byEmail) {
            $user = User::create([
                'name' => $data['name'] ?? 'Pasien',
                'email' => $data['email'] ?? $this->placeholderEmailFromPhone($data['phone']),
                'phone' => $data['phone'] ?? null,
                'role' => 'pengguna',
                'status' => 'active',
                'password' => $data['password'],
            ]);

            if ($byEmail) {
                EmailVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);
                EmailVerification::create([
                    'user_id' => $user->id,
                    'otp_code' => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            } else {
                \App\Models\PhoneVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);
                \App\Models\PhoneVerification::create([
                    'user_id' => $user->id,
                    'otp_code' => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            }

            return $user;
        });

        if (!empty($validated['email'])) {
            $subject = 'Kode OTP Verifikasi Akun Pasien';
            $body = 'Kode OTP verifikasi Anda: '.$otpCode.' (berlaku 10 menit).';
            try {
                Mail::raw($body, function ($message) use ($user, $subject) {
                    $message->to($user->email)
                        ->subject($subject);
                });
            } catch (Throwable $e) {
                Log::error('Gagal mengirim email OTP pasien', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
            return [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ];
        } else {
            // For phone registration - just return OTP in response (no WhatsApp integration)
            return [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                ],
                'otp' => $otpCode, // OTP untuk verifikasi (development only)
            ];
        }
    }
}