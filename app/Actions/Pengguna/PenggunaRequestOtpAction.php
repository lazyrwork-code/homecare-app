<?php

namespace App\Actions\Pengguna;

use App\Models\User;
use App\Services\OtpService;

class PenggunaRequestOtpAction
{
    public function __construct(
        protected OtpService $otp
    ) {}

    public function execute(array $data): array
    {
        $identifier = $data['phone'] ?? $data['email'];
        $type       = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::where($type, $identifier)->first();

        if (!$user) {
            return ['error' => 'Pengguna tidak ditemukan', 'status' => 404];
        }

        $otpCode = $this->otp->generate();
        $this->otp->send($user, $type, $otpCode);

        $response = [];

        if (config('app.debug')) {
            $response['otp_debug'] = $otpCode;
        }

        return $response;
    }
}