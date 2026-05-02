<?php

namespace App\Http\Controllers;

use App\Actions\Caregiver\CaregiverForgotPasswordAction;
use App\Actions\Caregiver\CaregiverLoginAction;
use App\Actions\Caregiver\CaregiverLogoutAction;
use App\Actions\Caregiver\CaregiverRegisterAction;
use App\Actions\Caregiver\CaregiverResetPasswordAction;
use App\Http\Requests\Caregiver\CaregiverForgotPasswordRequest;
use App\Http\Requests\Caregiver\CaregiverLoginRequest;
use App\Http\Requests\Caregiver\CaregiverRegisterRequest;
use App\Http\Requests\Caregiver\CaregiverResetPasswordRequest;
use App\Actions\Caregiver\CaregiverVerifyForgotPasswordOtpAction;
use App\Http\Requests\Caregiver\CaregiverVerifyForgotPasswordOtpRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverAuthController extends Controller
{
    use ApiResponse;

    // -------------------------------------------------------
    // Login
    // -------------------------------------------------------

    public function login(CaregiverLoginRequest $request, CaregiverLoginAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        $message = match ($result['caregiver']->status ?? null) {
            'pending'        => 'Akun Anda sedang menunggu aktivasi. Anda dapat melengkapi profil terlebih dahulu sebelum mulai menerima orderan.',
            'suspended'      => 'Akun Anda sedang diblokir sementara. Anda dapat login namun tidak dapat menggunakan fitur sistem.',
            'request_delete' => 'Permintaan penghapusan akun Anda sedang menunggu persetujuan admin. Anda dapat login namun tidak dapat menggunakan fitur sistem.',
            default          => 'Login berhasil.',
        };

        return $this->success($message, $result);
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------

    public function logout(Request $request, CaregiverLogoutAction $action): JsonResponse
    {
        $authorization = $request->header('Authorization');

        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return $this->error('Token tidak ditemukan.', null, 401);
        }

        $result = $action->execute(substr($authorization, 7));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Logout caregiver berhasil.');
    }

    // -------------------------------------------------------
    // Password
    // -------------------------------------------------------

    public function forgotPassword(CaregiverForgotPasswordRequest $request, CaregiverForgotPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message']);
    }

    public function verifyForgotPasswordOtp(CaregiverVerifyForgotPasswordOtpRequest $request, CaregiverVerifyForgotPasswordOtpAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], ['reset_token' => $result['reset_token']]);
    }

    public function resetPassword(CaregiverResetPasswordRequest $request, CaregiverResetPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Password caregiver berhasil direset.');
    }
}