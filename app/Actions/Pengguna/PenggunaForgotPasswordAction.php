<?php

namespace App\Actions\Pengguna;

use App\Mail\OtpVerificationMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

class PenggunaForgotPasswordAction
{
    public function __construct(
        protected WhatsAppService $whatsapp
    ) {}

    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($type, $identifier)->first();

        if (!$user) {
            // Balas sukses tetap, supaya tidak bisa di-enumerate
            return ['message' => 'Jika akun terdaftar, OTP akan dikirim'];
        }

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Invalidate OTP lama
        PasswordResetOtp::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        PasswordResetOtp::create([
            'user_id'    => $user->id,
            'otp_code'   => $otpCode,
            'expires_at' => now()->addMinutes(10),
        ]);

        if ($type === 'phone') {
            $sent = $this->whatsapp->sendOtp($user->phone, $otpCode, $user->name);

            if (!$sent) {
                Log::warning('OTP WhatsApp reset password gagal terkirim', [
                    'user_id' => $user->id,
                    'phone'   => $user->phone,
                ]);
            }
        } else {
            try {
                Mail::to($user->email)->send(new OtpVerificationMail($otpCode, $user->name));
            } catch (Throwable $e) {
                Log::error('Gagal kirim OTP reset password via email', [
                    'user_id' => $user->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $via      = $type === 'email' ? 'email' : 'WhatsApp';
        $response = ['message' => "Kode OTP telah dikirim ke {$via} Anda. Silakan periksa pesan masuk Anda."];

        if (config('app.debug')) {
            $response['otp_debug'] = $otpCode;
        }

        return $response;
    }
}