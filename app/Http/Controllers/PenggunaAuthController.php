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
use App\Interfaces\PenggunaAuthRepositoryInterface;
use App\Services\GoogleTokenService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * @OA\Tag(
 *     name="User - Auth",
 *     description="Endpoint autentikasi untuk pengguna (pasien)"
 * )
 */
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

    /**
     * @OA\Post(
     *     path="/api/pengguna/register",
     *     tags={"User - Auth"},
     *     summary="Registrasi pengguna baru",
     *     description="Mendaftarkan pengguna baru. Jika menggunakan nomor HP, OTP dikirim via WhatsApp. Jika menggunakan email, OTP dikirim via email.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","password","password_confirmation"},
     *             @OA\Property(property="name", type="string", example="Fabryzal Adam"),
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="phone", type="string", example="08512345678"),
     *             @OA\Property(property="password", type="string", example="password123"),
     *             @OA\Property(property="password_confirmation", type="string", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Registrasi berhasil, OTP dikirim",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Registrasi pasien berhasil, cek WhatsApp untuk OTP verifikasi"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Fabryzal Adam"),
     *                     @OA\Property(property="phone", type="string", example="08512345678")
     *                 )
     *             )
     *         )
     *     ),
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

    /**
     * @OA\Post(
     *     path="/api/pengguna/verify-otp",
     *     tags={"User - Auth"},
     *     summary="Verifikasi OTP registrasi",
     *     description="Verifikasi kode OTP yang dikirim via WhatsApp atau email. Salah satu antara email atau phone wajib diisi.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"otp"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="phone", type="string", example="08512345678"),
     *             @OA\Property(property="otp", type="string", example="431500")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP valid, akun berhasil diverifikasi",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Akun Anda telah aktif. Selamat datang di Homecare SOMA.")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Akun tidak ditemukan"),
     *     @OA\Response(response=422, description="OTP tidak valid atau sudah kedaluwarsa")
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
     *     summary="Login pengguna",
     *     description="Login menggunakan email atau nomor HP beserta password. Salah satu antara email atau phone wajib diisi.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="phone", type="string", example="08512345678"),
     *             @OA\Property(property="password", type="string", example="password123")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login berhasil",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Login berhasil"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Fabryzal Adam"),
     *                     @OA\Property(property="email", type="string", example="user@email.com"),
     *                     @OA\Property(property="phone", type="string", example="08512345678"),
     *                     @OA\Property(property="profile_photo_url", type="string", example="http://example.com/storage/foto.jpg")
     *                 ),
     *                 @OA\Property(property="token", type="string", example="abc123..."),
     *                 @OA\Property(property="expires_at", type="string", example="2026-04-01T15:00:00+07:00")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Email/phone atau password salah")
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
     *     summary="Login pengguna via Google",
     *     description="Login atau registrasi otomatis menggunakan Google id_token dari aplikasi mobile. Jika email belum terdaftar, akun baru akan dibuat secara otomatis.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_token"},
     *             @OA\Property(property="id_token", type="string", example="eyJhbGci...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login Google berhasil",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Login Google berhasil"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="Fabryzal Adam"),
     *                     @OA\Property(property="email", type="string", example="user@gmail.com"),
     *                     @OA\Property(property="profile_photo_url", type="string", example="https://lh3.googleusercontent.com/...")
     *                 ),
     *                 @OA\Property(property="token", type="string", example="abc123..."),
     *                 @OA\Property(property="expires_at", type="string", example="2026-04-01T15:00:00+07:00")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Token Google tidak valid"),
     *     @OA\Response(response=403, description="Akun tidak aktif atau bukan akun pengguna")
     * )
     */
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

        return $this->success($result['message'], $result);
    }

    // -------------------------------------------------------
    // Logout
    // -------------------------------------------------------

    /**
     * @OA\Post(
     *     path="/api/pengguna/logout",
     *     tags={"User - Auth"},
     *     summary="Logout pengguna",
     *     description="Mencabut token sesi aktif pengguna.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Logout berhasil",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Logout berhasil")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Token tidak ditemukan atau tidak valid")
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
     *     summary="Aktifkan kembali akun pengguna",
     *     description="Mengaktifkan kembali akun yang sebelumnya dinonaktifkan dan menerbitkan token baru.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="phone", type="string", example="08512345678"),
     *             @OA\Property(property="password", type="string", example="password123")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Akun berhasil diaktifkan kembali"),
     *     @OA\Response(response=401, description="Kredensial tidak valid"),
     *     @OA\Response(response=403, description="Akun belum diverifikasi")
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
     *     description="Mengirim link reset password ke email pengguna.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Link reset password berhasil dikirim"),
     *     @OA\Response(response=422, description="Email tidak terdaftar")
     * )
     */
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
    /**
     * @OA\Post(
     *     path="/api/pengguna/verify-forgot-password-otp",
     *     tags={"User - Auth"},
     *     summary="Verifikasi OTP reset password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","otp"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="otp", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OTP valid, reset_token dikembalikan"),
     *     @OA\Response(response=422, description="OTP tidak valid atau kedaluwarsa")
     * )
     */
    public function verifyForgotPasswordOtp(Request $request, PenggunaVerifyForgotPasswordOtpAction $action): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp'   => ['required', 'string', 'size:6'],
        ]);

        $result = $action->execute($request->only('email', 'otp'));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message'], ['reset_token' => $result['reset_token']]);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/reset-password",
     *     tags={"User - Auth"},
     *     summary="Reset password",
     *     description="Reset password menggunakan token yang dikirim ke email.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","token","password","password_confirmation"},
     *             @OA\Property(property="email", type="string", format="email", example="user@email.com"),
     *             @OA\Property(property="token", type="string", example="abc123token"),
     *             @OA\Property(property="password", type="string", example="newpassword123"),
     *             @OA\Property(property="password_confirmation", type="string", example="newpassword123")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Password berhasil direset"),
     *     @OA\Response(response=422, description="Token tidak valid atau kedaluwarsa")
     * )
     */
    public function resetPassword(Request $request, PenggunaResetPasswordAction $action): JsonResponse
    {
        $request->validate([
            'email'                 => ['required', 'email'],
            'token'                 => ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ]);

        $result = $action->execute($request->only('email', 'token', 'password', 'password_confirmation'));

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
     *     description="Mengambil isi syarat dan ketentuan layanan Homecare.",
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Syarat dan ketentuan"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="title", type="string", example="Syarat dan Ketentuan Layanan Homecare"),
     *                 @OA\Property(property="content", type="string", example="Dengan menggunakan aplikasi ini...")
     *             )
     *         )
     *     )
     * )
     */
    public function terms(): JsonResponse
    {
        $data = Cache::rememberForever('patient_terms', fn () => [
            'title'   => 'Syarat dan Ketentuan Layanan Homecare',
            'content' => 'Dengan menggunakan aplikasi ini, pengguna menyetujui bahwa data yang diberikan adalah benar dan dapat digunakan untuk keperluan layanan homecare, termasuk proses penjadwalan, komunikasi dengan tenaga kesehatan, serta peningkatan kualitas layanan. Penyimpanan dan pemrosesan data mengikuti kebijakan privasi yang berlaku, dan pengguna dapat mengajukan permohonan penghapusan data sesuai ketentuan hukum yang berlaku.',
        ]);

        return $this->success('Syarat dan ketentuan', $data);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/auth/google/redirect",
     *     tags={"User - Auth"},
     *     summary="Redirect ke Google OAuth (stub)",
     *     description="Endpoint ini belum diimplementasikan. Login Google dilakukan via id_token dari aplikasi mobile.",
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
     *     description="Endpoint callback Google OAuth. Saat ini hanya sebagai stub.",
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function handleGoogleCallback(): JsonResponse
    {
        return $this->success('Endpoint callback Google siap');
    }
}