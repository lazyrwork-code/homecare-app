<?php

namespace App\Actions\Pengguna;

use App\Jobs\SendEmailOtpJob;
use App\Jobs\SendWhatsAppOtpJob;
use App\Models\EmailVerification;
use App\Models\PhoneVerification;
use App\Models\User;

class PenggunaRequestOtpAction
{
    public function execute(array $data): array
    {
        $phone = $data['phone'] ?? null;
        $email = $data['email'] ?? null;

        $user = User::where('email', $email)
            ->orWhere('phone', $phone)
            ->first();

        if (!$user) {
            return ['error' => 'Pengguna tidak ditemukan', 'status' => 404];
        }

        // Generate OTP
        $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Simpan OTP
        if ($email) {
            EmailVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);

            EmailVerification::create([
                'user_id'    => $user->id,
                'otp_code'   => $otpCode,
                'expires_at' => now()->addMinutes(10),
            ]);
        } else {
            PhoneVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);
            PhoneVerification::create([
                'user_id'    => $user->id,
                'otp_code'   => $otpCode,
                'expires_at' => now()->addMinutes(10),
            ]);
        }

        // Kirim OTP
        if ($email) {
            dispatch(new SendEmailOtpJob($user, $otpCode));
        } else {
            dispatch(new SendWhatsAppOtpJob($user, $otpCode));
        }

        return ['message' => 'OTP berhasil dikirim', 'data' => $user];
    }
}
