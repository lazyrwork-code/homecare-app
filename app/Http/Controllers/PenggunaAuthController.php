<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\EmailVerification;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class PenggunaAuthController extends Controller
{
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
     *     @OA\Response(response=422, description="Gagal validasi (email/phone/password tidak valid)")
     * )
     */
    public function register(Request $request): JsonResponse
    {
        $rules = [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['sometimes', 'required_without:phone', 'email:rfc,dns', 'unique:users,email'],
            'phone' => ['sometimes', 'required_without:email', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
        $messages = [
            'email.required_without' => 'Email atau nomor HP wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'phone.required_without' => 'Email atau nomor HP wajib diisi',
            'phone.unique' => 'Nomor HP sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
            'name.max' => 'Nama yang kamu masukkan terlalu panjang. Maksimal 255 karakter.',
        ];
        $validated = $request->validate($rules, $messages);
        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $byEmail = !empty($validated['email']);
        $user = DB::transaction(function () use ($request, $validated, $otpCode, $byEmail) {
            $user = User::create([
                'name' => $validated['name'] ?? 'Pasien',
                'email' => $validated['email'] ?? $this->placeholderEmailFromPhone($validated['phone']),
                'phone' => $validated['phone'] ?? null,
                'role' => 'pengguna',
                'status' => 'active',
                'password' => $validated['password'],
            ]);

            if ($byEmail) {
                EmailVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);
                EmailVerification::create([
                    'user_id' => $user->id,
                    'otp_code' => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            } else {
                \App\Models\PhoneVerification::where('user_id', $user->id)
                    ->whereNull('used_at')
                    ->update(['used_at' => now()]);
                \App\Models\PhoneVerification::create([
                    'user_id' => $user->id,
                    'otp_code' => $otpCode,
                    'expires_at' => now()->addMinutes(10),
                ]);
            }

            return $user;
        });

        if (!empty($validated['email'])) {
            $subject = 'Kode OTP Verifikasi Akun Pasien';
            $body = 'Kode OTP verifikasi Anda: '.$otpCode.' (berlaku 10 menit).';
            try {
                Mail::raw($body, function ($message) use ($user, $subject) {
                    $message->to($user->email)
                        ->subject($subject);
                });
            } catch (Throwable $e) {
                Log::error('Gagal mengirim email OTP pasien', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
            return response()->json([
                'message' => 'Registrasi pasien berhasil, cek email untuk OTP verifikasi',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ], 201);
        } else {
            // For phone registration - just return OTP in response (no WhatsApp integration)
            return response()->json([
                'message' => 'Registrasi pasien berhasil, gunakan OTP berikut untuk verifikasi',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                ],
                'otp' => $otpCode, // OTP untuk verifikasi (development only)
            ], 201);
        }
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
        return response()->json([
            'message' => 'Endpoint redirect Google siap, integrasi OAuth belum diimplementasikan',
        ], 501);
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
        return response()->json([
            'message' => 'Endpoint callback Google siap, integrasi OTP email menggunakan Google sudah tersedia pada proses registrasi',
        ]);
    }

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
    public function verifyOtp(Request $request): JsonResponse
    {
        $rules = [
            'email' => ['sometimes', 'required_without:phone', 'email:rfc,dns'],
            'phone' => ['sometimes', 'required_without:email', 'string'],
            'otp' => ['required', 'digits:6'],
        ];
        $messages = [
            'email.required_without' => 'Email atau nomor HP wajib diisi',
            'email.email' => 'Format email tidak valid',
            'phone.required_without' => 'Email atau nomor HP wajib diisi',
            'otp.required' => 'Kode OTP wajib diisi',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ];
        $validated = $request->validate($rules, $messages);

        if (!empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();
            if (! $user) {
                return response()->json([
                    'message' => 'Akun tidak ditemukan',
                ], 404);
            }
            $record = EmailVerification::where('user_id', $user->id)
                ->where('otp_code', $validated['otp'])
                ->whereNull('used_at')
                ->orderByDesc('id')
                ->first();
            if (! $record) {
                return response()->json([
                    'message' => 'Kode OTP tidak valid atau sudah digunakan',
                ], 422);
            }
            if ($record->expires_at->isPast()) {
                return response()->json([
                    'message' => 'Kode OTP sudah kedaluwarsa',
                ], 422);
            }
            DB::transaction(function () use ($user, $record) {
                $record->used_at = now();
                $record->save();
                if (! $user->email_verified_at) {
                    $user->email_verified_at = now();
                    $user->save();
                }
            });
            return response()->json([
                'message' => 'Email berhasil diverifikasi',
            ]);
        } else {
            $user = User::where('phone', $validated['phone'])->first();
            if (! $user) {
                return response()->json([
                    'message' => 'Akun tidak ditemukan',
                ], 404);
            }
            $record = \App\Models\PhoneVerification::where('user_id', $user->id)
                ->where('otp_code', $validated['otp'])
                ->whereNull('used_at')
                ->orderByDesc('id')
                ->first();
            if (! $record) {
                return response()->json([
                    'message' => 'Kode OTP tidak valid atau sudah digunakan',
                ], 422);
            }
            if ($record->expires_at->isPast()) {
                return response()->json([
                    'message' => 'Kode OTP sudah kedaluwarsa',
                ], 422);
            }
            DB::transaction(function () use ($user, $record) {
                $record->used_at = now();
                $record->save();
                if (! $user->phone_verified_at) {
                    $user->phone_verified_at = now();
                    $user->save();
                }
            });
            return response()->json([
                'message' => 'Nomor HP berhasil diverifikasi',
            ]);
        }
    }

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
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['sometimes', 'required_without:phone', 'email:rfc,dns'],
            'phone' => ['sometimes', 'required_without:email', 'string'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Pastikan email atau nomor HP dan password sudah diisi dengan benar.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $user = null;
        if (!empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();
        } else {
            $user = User::where('phone', $validated['phone'])->first();
        }

        if (! $user) {
            return response()->json([
                'message' => 'Akun tidak ditemukan. Pastikan kamu sudah mendaftar sebelumnya.',
            ], 401);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Password yang kamu masukkan salah. Silakan coba lagi atau gunakan fitur lupa password.',
            ], 401);
        }

        if (!empty($validated['email'])) {
            if (! $user->email_verified_at) {
                return response()->json([
                    'message' => 'Akunmu belum diverifikasi melalui email.',
                ], 403);
            }
        } else {
            if (! $user->phone_verified_at) {
                return response()->json([
                    'message' => 'Akunmu belum diverifikasi melalui nomor HP.',
                ], 403);
            }
        }

        if ($user->status && $user->status !== 'active') {
            return response()->json([
                'message' => 'Akunmu belum aktif atau sedang dinonaktifkan. Silakan hubungi tim kami untuk informasi lebih lanjut.',
            ], 403);
        }

        $token = Str::random(60);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        UserSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ]);
    }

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
    public function reactivate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['sometimes', 'required_without:phone', 'email:rfc,dns'],
            'phone' => ['sometimes', 'required_without:email', 'string'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Pastikan email atau nomor HP dan password sudah diisi dengan benar.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $user = null;
        if (!empty($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();
        } else {
            $user = User::where('phone', $validated['phone'])->first();
        }

        if (! $user) {
            return response()->json([
                'message' => 'Akun tidak ditemukan. Pastikan kamu sudah mendaftar sebelumnya.',
            ], 401);
        }

        if ($user->role !== 'pengguna') {
            return response()->json([
                'message' => 'Akun ini bukan akun pengguna.',
            ], 403);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Password yang kamu masukkan salah.',
            ], 401);
        }

        if (!empty($validated['email'])) {
            if (! $user->email_verified_at) {
                return response()->json([
                    'message' => 'Akunmu belum diverifikasi melalui email.',
                ], 403);
            }
        } else {
            if (! $user->phone_verified_at) {
                return response()->json([
                    'message' => 'Akunmu belum diverifikasi melalui nomor HP.',
                ], 403);
            }
        }

        if ($user->status !== 'active') {
            $user->status = 'active';
            $user->save();
        }

        $token = Str::random(60);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        UserSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Akun berhasil diaktifkan kembali',
            'token' => $token,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ]);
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
    public function loginWithGoogle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token='.urlencode($validated['id_token']);

        $raw = @file_get_contents($verifyUrl);

        if ($raw === false) {
            return response()->json([
                'message' => 'Token Google tidak valid',
            ], 401);
        }

        $data = json_decode($raw, true);

        if (! is_array($data) || empty($data['email'])) {
            return response()->json([
                'message' => 'Token Google tidak valid',
            ], 401);
        }

        $clientId = env('GOOGLE_CLIENT_ID');

        if ($clientId && ($data['aud'] ?? null) !== $clientId) {
            return response()->json([
                'message' => 'Token Google tidak cocok dengan aplikasi ini',
            ], 401);
        }

        $emailVerified = $data['email_verified'] ?? $data['email_verified'] ?? null;

        if ($emailVerified !== 'true' && $emailVerified !== true) {
            return response()->json([
                'message' => 'Email Google belum terverifikasi',
            ], 403);
        }

        $email = $data['email'];
        $name = $data['name'] ?? 'Pasien';

        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->role && $user->role !== 'pengguna') {
                return response()->json([
                    'message' => 'Akun ini terdaftar sebagai '.$user->role.', tidak dapat digunakan untuk login pasien',
                ], 403);
            }

            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
            }

            if (! $user->role) {
                $user->role = 'pengguna';
            }

            if (! $user->status) {
                $user->status = 'active';
            }

            $user->save();
        } else {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'role' => 'pengguna',
                'status' => 'active',
                'password' => Str::random(32),
                'email_verified_at' => now(),
            ]);
        }

        if ($user->status && $user->status !== 'active') {
            return response()->json([
                'message' => 'Akun pengguna tidak aktif',
            ], 403);
        }

        $token = Str::random(60);

        UserSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        UserSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Login Google berhasil',
            'token' => $token,
            'expires_at' => now()->addMinutes(120)->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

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
    public function logout(Request $request): JsonResponse
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 401);
        }

        $token = substr($authorization, 7);

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        $session->revoked_at = now();
        $session->save();

        return response()->json([
            'message' => 'Logout berhasil',
        ]);
    }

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
        $data = Cache::rememberForever('patient_terms', function () {
            return [
                'title' => 'Syarat dan Ketentuan Layanan Homecare',
                'content' => 'Dengan menggunakan aplikasi ini, pasien menyetujui bahwa data yang diberikan adalah benar dan dapat digunakan untuk keperluan layanan homecare, termasuk proses penjadwalan, komunikasi dengan tenaga kesehatan, serta peningkatan kualitas layanan. Penyimpanan dan pemrosesan data mengikuti kebijakan privasi yang berlaku, dan pasien dapat mengajukan permohonan penghapusan data sesuai ketentuan hukum yang berlaku.',
            ];
        });

        return response()->json($data);
    }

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
    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email:rfc,dns'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return response()->json([
                'message' => 'Link reset password telah dikirim ke email',
            ]);
        }

        return response()->json([
            'message' => 'Gagal mengirim link reset password',
        ], 422);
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
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email:rfc,dns'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Password berhasil direset',
            ]);
        }

        return response()->json([
            'message' => 'Token reset password tidak valid atau kedaluwarsa',
        ], 422);
    }

    private function placeholderEmailFromPhone(?string $phone): string
    {
        $digits = $phone ? preg_replace('/[^0-9]/', '', $phone) : Str::random(8);
        return 'hp'.$digits.'@local.invalid';
    }
}
