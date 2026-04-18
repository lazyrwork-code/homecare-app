<?php

namespace App\Http\Controllers;

use App\Actions\Pengguna\PenggunaForgotPasswordAction;
use App\Actions\Pengguna\PenggunaLoginAction;
use App\Actions\Pengguna\PenggunaLogoutAction;
use App\Actions\Pengguna\PenggunaRegisterAction;
use App\Actions\Pengguna\PenggunaRequestOtpAction;
use App\Actions\Pengguna\PenggunaResetPasswordAction;
use App\Actions\Pengguna\PenggunaVerifyForgotPasswordOtpAction;
use App\Http\Requests\Pengguna\PenggunaAuthRequest;
use App\Http\Requests\Pengguna\PenggunaForgotPasswordRequest;
use App\Http\Requests\Pengguna\PenggunaLoginGoogleRequest;
use App\Http\Requests\Pengguna\PenggunaReactivateRequest;
use App\Http\Requests\Pengguna\PenggunaRegisterRequest;
use App\Http\Requests\Pengguna\PenggunaRequestOtpRequest;
use App\Http\Requests\Pengguna\PenggunaVerifyOtpRequest;
use App\Http\Requests\Pengguna\PenggunaVerifyForgotPasswordOtpRequest;
use App\Http\Requests\Pengguna\PenggunaResetPasswordRequest;
use App\Interfaces\PenggunaAuthRepositoryInterface;
use App\Services\GoogleTokenService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PenggunaAuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PenggunaAuthRepositoryInterface $authRepo,
        protected GoogleTokenService $googleToken
    ) {}

    // -------------------------------------------------------
    // Register
    // -------------------------------------------------------
    public function register(PenggunaRegisterRequest $request, PenggunaRegisterAction $action): JsonResponse
    {
        $validated = $request->validated();
        $result    = $action->execute($validated);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        $message = !empty($validated['phone'])
            ? 'Registrasi pengguna berhasil, cek WhatsApp untuk OTP verifikasi'
            : 'Registrasi pengguna berhasil, cek email untuk OTP verifikasi';

        return $this->success($message, $result, 201);
    }

    public function requestOtp(PenggunaRequestOtpRequest $request, PenggunaRequestOtpAction $action): JsonResponse
    {
        $validated = $request->validated();

        $result = $action->execute($validated);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('OTP berhasil dikirim');
    }

    // -------------------------------------------------------
    // OTP
    // -------------------------------------------------------

    public function verifyOtp(PenggunaVerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authRepo->verifyOtp($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message']);
    }

    // -------------------------------------------------------
    // Login
    // -------------------------------------------------------
    public function login(PenggunaAuthRequest $request, PenggunaLoginAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Login berhasil', $result);
    }

    public function loginWithGoogle(PenggunaLoginGoogleRequest $request): JsonResponse
    {
        $googleData = $this->googleToken->verify($request->validated()['id_token']);

        if (isset($googleData['error'])) {
            return $this->error($googleData['error'], null, $googleData['status']);
        }

        $result = $this->authRepo->loginWithGoogle($googleData);
        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success("Login Google Berhasil", $result);
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------

    public function logout(Request $request, PenggunaLogoutAction $action): JsonResponse
    {
        $token = substr($request->header('Authorization'), 7);
        
        $result = $action->execute($token);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Logout berhasil');
    }

    // -------------------------------------------------------
    // Reactivate
    // -------------------------------------------------------

    public function reactivate(PenggunaReactivateRequest $request): JsonResponse
    {
        $result = $this->authRepo->reactivate($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], $result);
    }

    // -------------------------------------------------------
    // Password
    // -------------------------------------------------------

    // Tambah import

    public function forgotPassword(PenggunaForgotPasswordRequest $request, PenggunaForgotPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message']);
    }

    // Endpoint baru — verify OTP reset password

    public function verifyForgotPasswordOtp(PenggunaVerifyForgotPasswordOtpRequest $request, PenggunaVerifyForgotPasswordOtpAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], ['reset_token' => $result['reset_token']]);
    }

    public function resetPassword(PenggunaResetPasswordRequest $request, PenggunaResetPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Password berhasil direset');
    }

    // -------------------------------------------------------
    // Terms & Google OAuth Stubs
    // -------------------------------------------------------

    public function terms(): JsonResponse
    {
        $data = Cache::rememberForever('patient_terms', fn () => [
            'title'   => 'Syarat dan Ketentuan Layanan Homecare',
            'content' => 'Dengan menggunakan aplikasi ini, pengguna menyetujui bahwa data yang diberikan adalah benar dan dapat digunakan untuk keperluan layanan homecare, termasuk proses penjadwalan, komunikasi dengan tenaga kesehatan, serta peningkatan kualitas layanan. Penyimpanan dan pemrosesan data mengikuti kebijakan privasi yang berlaku, dan pengguna dapat mengajukan permohonan penghapusan data sesuai ketentuan hukum yang berlaku.',
        ]);

        return $this->success('Syarat dan ketentuan', $data);
    }

    public function redirectToGoogle(): JsonResponse
    {
        return $this->error('Endpoint redirect Google siap, integrasi OAuth belum diimplementasikan', null, 501);
    }


    public function handleGoogleCallback(): JsonResponse
    {
        return $this->success('Endpoint callback Google siap');
    }
}