<?php

namespace App\Actions\Pengguna;

use App\Models\EmailVerification;
use App\Models\PhoneVerification;
use App\Models\User;
use App\Mail\OtpVerificationMail;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PenggunaRegisterAction
{
    public function __construct(
        protected WhatsAppService $whatsapp
    ) {}

    public function execute(array $data): array
    {
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $byPhone = !empty($data['phone']);

        $user = DB::transaction(function () use ($data, $otpCode, $byPhone) {

            if ($byPhone) {
                User::onlyTrashed()->where('phone', $data['phone'])->forceDelete();
            } else {
                User::onlyTrashed()->where('email', $data['email'])->forceDelete();
            }

            $user = User::create([
                'name'     => $data['name'] ?? 'Pengguna',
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
            $sent = $this->whatsapp->sendOtp($user->phone, $otpCode, $user->name);

            if (!$sent) {
                Log::warning('OTP Whatsapp gagal terkirim, silakan verifikasi ulang di bagian profil', [
                    'user_id' => $user->id,
                    'phone'   => $user->phone,
                ]);
            }

            $response = [
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'phone' => $user->phone,
                ],
            ];

            // Tampilkan OTP di response hanya saat development
            if (config('app.debug')) {
                $response['otp_debug'] = $otpCode;
            }

            return $response;
        }

        // Kirim via email
        try {
            Mail::to($user->email)->send(new OtpVerificationMail($otpCode, $user->name));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP Pengguna', [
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