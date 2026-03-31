<?php

namespace App\Actions\Pengguna;

use App\Models\EmailVerification;
use App\Models\PhoneVerification;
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

        // Prioritas phone, email hanya kalau tidak ada phone
        $byPhone = !empty($data['phone']);
        $byEmail = !empty($data['email']) && !$byPhone;

        $user = DB::transaction(function () use ($data, $otpCode, $byPhone) {
            $user = User::create([
                'name'     => $data['name'] ?? 'Pasien',
                'email'    => $data['email'] ?? $this->placeholderEmailFromPhone($data['phone'] ?? null),
                'phone'    => $data['phone'] ?? null,
                'role'     => 'pengguna',
                'role_id'  => '3',
                'status'   => 'active',
                'password' => $data['password'],
            ]);

            if ($byPhone) {
                PhoneVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);

                PhoneVerification::create([
                    'user_id'    => $user->id,
                    'otp_code'   => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            } else {
                EmailVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);

                EmailVerification::create([
                    'user_id'    => $user->id,
                    'otp_code'   => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            }

            return $user;
        });

        if ($byPhone) {
            // TODO: ganti dengan kirim WhatsApp saat provider sudah ada
            return [
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'phone' => $user->phone,
                ],
                'otp' => $otpCode, // OTP untuk verifikasi (development only)
            ];
        }

        // Kirim via email
        $subject = 'Kode OTP Verifikasi Akun Pasien';
        $body    = 'Kode OTP verifikasi Anda: ' . $otpCode . ' (berlaku 10 menit).';

        try {
            Mail::raw($body, function ($message) use ($user, $subject) {
                $message->to($user->email)->subject($subject);
            });
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP pasien', [
                'user_id' => $user->id,
                'email'   => $user->email,
                'error'   => $e->getMessage(),
            ]);
        }

        return [
            'user' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
        ];
    }

    private function placeholderEmailFromPhone(?string $phone): string
    {
        $digits = $phone ? preg_replace('/[^0-9]/', '', $phone) : \Illuminate\Support\Str::random(8);
        return 'hp' . $digits . '@local.invalid';
    }
}