<?php

namespace App\Services;

use App\Jobs\SendEmailOtpJob;
use App\Jobs\SendWhatsAppOtpJob;
use App\Models\EmailVerification;
use App\Models\PhoneVerification;
use App\Models\User;

class OtpService
{
    public function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function send(User $user, string $type, string $otpCode): void
    {
        if ($type === 'email') {
            EmailVerification::where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            EmailVerification::create([
                'user_id'    => $user->id,
                'otp_code'   => $otpCode,
                'expires_at' => now()->addMinutes(10),
            ]);

            dispatch(new SendEmailOtpJob($user, $otpCode));
        } else {
            PhoneVerification::where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            PhoneVerification::create([
                'user_id'    => $user->id,
                'otp_code'   => $otpCode,
                'expires_at' => now()->addMinutes(10),
            ]);
            dispatch(new SendEmailOtpJob($user, $otpCode));
            // dispatch(new SendWhatsAppOtpJob($user, $otpCode));
        }
    }
}