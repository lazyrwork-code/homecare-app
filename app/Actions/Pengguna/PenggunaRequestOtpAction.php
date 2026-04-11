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
        $identifier = $data['phone'] ?? $data['email'];
        $type       = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($type, $identifier)->first();

        if (!$user) {
            return ['error' => 'Pengguna tidak ditemukan', 'status' => 404];
        }

        $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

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

            dispatch(new SendWhatsAppOtpJob($user, $otpCode));
        }

        $response = ['message' => 'OTP berhasil dikirim'];

        if (config('app.debug')) {
            $response['otp_debug'] = $otpCode;
        }

        return $response;
    }
}
