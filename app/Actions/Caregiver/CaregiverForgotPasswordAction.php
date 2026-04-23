<?php

namespace App\Actions\Caregiver;

use App\Jobs\SendEmailOtpJob;
use App\Jobs\SendWhatsAppOtpJob;
use App\Models\PasswordResetOtp;
use App\Models\User;

class CaregiverForgotPasswordAction
{
    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type       = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user       = User::where($type, $identifier)->where('role', 'caregiver')->first();

        if (!$user) {
            return ['message' => 'Jika akun terdaftar, OTP akan dikirim'];
        }

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        PasswordResetOtp::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        PasswordResetOtp::create([
            'user_id'    => $user->id,
            'otp_code'   => $otpCode,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Dispatch ke queue — tidak blocking
        if ($type === 'phone') {
            dispatch(new SendWhatsAppOtpJob($user, $otpCode));
        } else {
            dispatch(new SendEmailOtpJob($user, $otpCode));
        }

        $via      = $type === 'email' ? 'email' : 'WhatsApp';
        $response = ['message' => "Kode OTP telah dikirim ke {$via} Anda. Silakan periksa pesan masuk Anda."];

        if (config('app.debug')) {
            $response['otp_debug'] = $otpCode;
        }

        return $response;
    }
}