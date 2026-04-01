<?php

namespace App\Http\Controllers;

use App\Actions\Pengguna\PenggunaForgotPasswordAction;
use App\Actions\Pengguna\PenggunaLoginAction;
use App\Actions\Pengguna\PenggunaLogoutAction;
use App\Actions\Pengguna\PenggunaRegisterAction;
use App\Actions\Pengguna\PenggunaResetPasswordAction;
use App\Http\Requests\Pengguna\PenggunaAuthRequest;
use App\Http\Requests\Pengguna\PenggunaForgotPasswordRequest;
use App\Http\Requests\Pengguna\PenggunaLoginGoogleRequest;
use App\Http\Requests\Pengguna\PenggunaReactivateRequest;
use App\Http\Requests\Pengguna\PenggunaRegisterRequest;
use App\Http\Requests\Pengguna\PenggunaVerifyOtpRequest;
use App\Repositories\PenggunaAuthRepositoryInterface;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PenggunaAuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected PenggunaAuthRepositoryInterface $authRepo
    ) {}

    // -------------------------------------------------------
    // Register
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/pengguna/register",
     *     tags={"User - Auth"},
     *     summary="Registrasi pasien",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password","password_confirmation"},
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="password_confirmation", type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Registrasi berhasil, OTP dikirim"),
     *     @OA\Response(response=422, description="Gagal validasi")
     * )
     */
    public function register(PenggunaRegisterRequest $request, PenggunaRegisterAction $action): JsonResponse
    {
        $validated = $request->validated();
        $result    = $action->execute($validated);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        // Prioritas phone, email hanya kalau tidak ada phone
        $message = !empty($validated['phone'])
            ? 'Registrasi pasien berhasil, cek WhatsApp untuk OTP verifikasi'
            : 'Registrasi pasien berhasil, cek email untuk OTP verifikasi';

        return $this->success($message, $result, 201);
    }
    // -------------------------------------------------------
    // OTP
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/pengguna/verify-otp",
     *     tags={"User - Auth"},
     *     summary="Verifikasi OTP registrasi",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"otp"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="otp", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Akun tidak ditemukan"),
     *     @OA\Response(response=422, description="OTP invalid")
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/api/pengguna/login",
     *     tags={"User - Auth"},
     *     summary="Login pasien dengan email/phone & password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="password", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function login(PenggunaAuthRequest $request, PenggunaLoginAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Login berhasil', $result);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/login/google",
     *     tags={"User - Auth"},
     *     summary="Login pasien menggunakan Google id_token",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_token"},
     *             @OA\Property(property="id_token", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function loginWithGoogle(PenggunaLoginGoogleRequest $request): JsonResponse
    {
        $googleData = $this->verifyGoogleToken($request->validated()['id_token']);

        if (isset($googleData['error'])) {
            return $this->error($googleData['error'], null, $googleData['status']);
        }

        $result = $this->authRepo->loginWithGoogle($googleData);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], $result);
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/pengguna/logout",
     *     tags={"User - Auth"},
     *     summary="Logout pasien",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function logout(Request $request, PenggunaLogoutAction $action): JsonResponse
    {
        $authorization = $request->header('Authorization');

        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return $this->error('Token tidak ditemukan', null, 401);
        }

        $result = $action->execute(substr($authorization, 7));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Logout berhasil');
    }

    // -------------------------------------------------------
    // Reactivate
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/pengguna/reactivate",
     *     tags={"User - Auth"},
     *     summary="Aktifkan kembali akun pengguna dan terbitkan token baru",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="password", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=401, description="Unauthorized"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/api/pengguna/forgot-password",
     *     tags={"User - Auth"},
     *     summary="Kirim link reset password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=422, description="Gagal")
     * )
     */
    public function forgotPassword(PenggunaForgotPasswordRequest $request, PenggunaForgotPasswordAction $action): JsonResponse
    {
        $result = $action->execute($request->validated()['email']);

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Link reset password telah dikirim ke email');
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/reset-password",
     *     tags={"User - Auth"},
     *     summary="Reset password dengan token",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","token","password","password_confirmation"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="password_confirmation", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=422, description="Token invalid atau kedaluwarsa")
     * )
     */
    public function resetPassword(Request $request, PenggunaResetPasswordAction $action): JsonResponse
    {
        $request->validate([
            'email'                 => ['required', 'email:rfc,dns'],
            'token'                 => ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $result = $action->execute($request->only('email', 'password', 'password_confirmation', 'token'));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success('Password berhasil direset');
    }

    // -------------------------------------------------------
    // Terms & Google OAuth Stubs
    // -------------------------------------------------------

    /**
     * @OA\Get(
     *     path="/api/pengguna/terms",
     *     tags={"User - Auth"},
     *     summary="Ambil syarat dan ketentuan",
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function terms(): JsonResponse
    {
        $data = Cache::rememberForever('patient_terms', fn () => [
            'title'   => 'Syarat dan Ketentuan Layanan Homecare',
            'content' => 'Dengan menggunakan aplikasi ini, pasien menyetujui bahwa data yang diberikan adalah benar dan dapat digunakan untuk keperluan layanan homecare, termasuk proses penjadwalan, komunikasi dengan tenaga kesehatan, serta peningkatan kualitas layanan. Penyimpanan dan pemrosesan data mengikuti kebijakan privasi yang berlaku, dan pasien dapat mengajukan permohonan penghapusan data sesuai ketentuan hukum yang berlaku.',
        ]);

        return $this->success('Syarat dan ketentuan', $data);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/auth/google/redirect",
     *     tags={"User - Auth"},
     *     summary="Redirect ke Google OAuth (stub)",
     *     @OA\Response(response=501, description="Not Implemented")
     * )
     */
    public function redirectToGoogle(): JsonResponse
    {
        return $this->error('Endpoint redirect Google siap, integrasi OAuth belum diimplementasikan', null, 501);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/auth/google/callback",
     *     tags={"User - Auth"},
     *     summary="Callback Google OAuth (stub)",
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function handleGoogleCallback(): JsonResponse
    {
        return $this->success('Endpoint callback Google siap');
    }

    // -------------------------------------------------------
    // Private Helper
    // -------------------------------------------------------

    private function verifyGoogleToken(string $idToken): array
    {
        $raw = @file_get_contents(
            'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken)
        );

        if ($raw === false) {
            return ['error' => 'Token Google tidak valid', 'status' => 401];
        }

        $data = json_decode($raw, true);

        if (!is_array($data) || empty($data['email'])) {
            return ['error' => 'Token Google tidak valid', 'status' => 401];
        }

        $clientId = config('services.google.client_id');

        if ($clientId && ($data['aud'] ?? null) !== $clientId) {
            return ['error' => 'Token Google tidak cocok dengan aplikasi ini', 'status' => 401];
        }

        $emailVerified = $data['email_verified'] ?? null;

        if ($emailVerified !== 'true' && $emailVerified !== true) {
            return ['error' => 'Email Google belum terverifikasi', 'status' => 403];
        }

        return $data;
    }
}