<?php

namespace App\Http\Controllers;

use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CaregiverAuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/caregiver/register",
     *     tags={"Caregiver - Auth"},
     *     summary="Registrasi perawat",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"name","nik","birth_place","birth_date","gender","document","photo_profile","ktp","email","password","password_confirmation","home_address","work_address","profession"},
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="nik", type="string"),
     *                 @OA\Property(property="no_str", type="string", description="Nomor STR (Surat Tanda Registrasi)"),
     *                 @OA\Property(property="birth_place", type="string"),
     *                 @OA\Property(property="birth_date", type="string", format="date"),
     *                 @OA\Property(property="gender", type="string", enum={"male","female"}),
     *                 @OA\Property(property="document", type="string", format="binary"),
     *                 @OA\Property(property="photo_profile", type="string", format="binary"),
     *                 @OA\Property(property="ktp", type="string", format="binary"),
     *                 @OA\Property(property="description", type="string"),
     *                 @OA\Property(property="home_address", type="string"),
     *                 @OA\Property(property="work_address", type="string"),
     *                 @OA\Property(property="profession", type="string"),
     *                 @OA\Property(property="email", type="string", format="email"),
     *                 @OA\Property(property="password", type="string"),
     *                 @OA\Property(property="password_confirmation", type="string")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:50', 'unique:caregiver_profiles,nik'],
            'no_str' => ['nullable', 'string', 'max:50'],
            'birth_place' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date'],
            'gender' => ['required', 'in:male,female'],
            'document' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
            'photo_profile' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'ktp' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'description' => ['nullable', 'string'],
            'home_address' => ['required', 'string'],
            'work_address' => ['required', 'string'],
            'profession' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc,dns', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nik.unique' => 'NIK sudah terdaftar, gunakan NIK lain.',
            'email.unique' => 'Email sudah terdaftar, gunakan email lain.',
            'document.mimes' => 'Dokumen harus berupa file PDF, DOC, DOCX, atau gambar JPG/JPEG/PNG.',
            'document.required' => 'Dokumen harus diunggah.',
            'document.max' => 'Dokumen yang kamu unggah tidak valid. Pastikan formatnya pdf, doc, docx, jpg, atau png, dan ukurannya tidak melebihi 10MB.',
            'photo_profile.required' => 'Foto profil harus diunggah.',
            'photo_profile.image' => 'Foto profil yang kamu unggah tidak valid. Pastikan berupa gambar dan ukurannya tidak melebihi 5MB.',
            'photo_profile.max' => 'Foto profil yang kamu unggah tidak valid. Pastikan berupa gambar dan ukurannya tidak melebihi 5MB.',
            'ktp.required' => 'Foto KTP harus diunggah.',
            'ktp.image' => 'Foto KTP yang kamu unggah tidak valid. Pastikan berupa gambar dan ukurannya tidak melebihi 10MB.',
            'ktp.max' => 'Foto KTP yang kamu unggah tidak valid. Pastikan berupa gambar dan ukurannya tidak melebihi 10MB.',
            'password.min' => 'Password minimal 8 karakter dan harus sama dengan konfirmasi password yang kamu isi.',
            'password.confirmed' => 'Password minimal 8 karakter dan harus sama dengan konfirmasi password yang kamu isi.',
        ]);

        $documentPath = $request->file('document')->store('nurse-documents', 'public');
        $photoPath = $request->file('photo_profile')->store('nurse-photos', 'public');
        $ktpPath = $request->file('ktp')->store('nurse-ktp', 'public');

        $user = DB::transaction(function () use ($validated, $documentPath, $photoPath, $ktpPath) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => 'caregiver',
                'status' => 'active',
                'password' => Hash::make($validated['password']),
                'birth_place' => $validated['birth_place'],
                'birth_date' => $validated['birth_date'],
                'gender' => $validated['gender'],
            ]);

            CaregiverProfile::create([
                'user_id' => $user->id,
                'nik' => $validated['nik'],
                'no_str' => $validated['no_str'] ?? null,
                'document_path' => $documentPath,
                'profile_photo_path' => $photoPath,
                'ktp_photo_path' => $ktpPath,
                'description' => $validated['description'] ?? null,
                'home_address' => $validated['home_address'],
                'work_address' => $validated['work_address'],
                'profession' => $validated['profession'],
                'status' => 'active',
            ]);

            return $user;
        });

        return response()->json([
            'message' => 'Registrasi perawat berhasil',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }

    /**
     * @OA\Post(
     *     path="/api/caregiver/login",
     *     tags={"Caregiver - Auth"},
     *     summary="Login perawat dengan email & password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email"),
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
            'email' => ['required', 'email:rfc,dns'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Pastikan email dan password sudah diisi dengan benar.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json([
                'message' => 'Email yang kamu masukkan tidak ditemukan. Pastikan kamu sudah mendaftar sebagai perawat.',
            ], 401);
        }

        if ($user->role !== 'caregiver') {
            return response()->json([
                'message' => 'Akun ini bukan akun perawat. Pastikan kamu login menggunakan akun yang didaftarkan sebagai perawat.',
            ], 401);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            if ($user->password === $validated['password']) {
                $user->password = $validated['password'];
                $user->save();
            } else {
                return response()->json([
                    'message' => 'Password yang kamu masukkan salah. Silakan coba lagi atau gunakan fitur lupa password.',
                ], 401);
            }
        }

        if (! $user->email_verified_at) {
            $user->email_verified_at = now();
            $user->save();
        }

        $profile = CaregiverProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Data profil perawat tidak ditemukan. Silahkan hubungi tim support untuk bantuan lebih lanjut.',
            ], 404);
        }

        if ($profile->status !== 'active') {
            return response()->json([
                'message' => 'Akunmu belum aktif atau sedang dinonaktifkan. Silakan hubungi tim kami untuk informasi lebih lanjut.',
            ], 403);
        }

        $token = Str::random(60);

        CaregiverSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        CaregiverSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Login perawat berhasil',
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
     *     path="/api/caregiver/login/google",
     *     tags={"Caregiver - Auth"},
     *     summary="Login perawat menggunakan Google id_token",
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

        $user = User::where('email', $email)->first();

        if (! $user) {
            return response()->json([
                'message' => 'Akun perawat belum terdaftar, silakan registrasi terlebih dahulu',
            ], 404);
        }

        if ($user->role !== 'caregiver') {
            return response()->json([
                'message' => 'Akun ini bukan perawat, tidak dapat digunakan untuk login perawat',
            ], 403);
        }

        if (! $user->email_verified_at) {
            $user->email_verified_at = now();
            $user->save();
        }

        $profile = CaregiverProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Profil perawat tidak ditemukan',
            ], 404);
        }

        if ($profile->status !== 'active') {
            return response()->json([
                'message' => 'Akun perawat tidak aktif',
            ], 403);
        }

        $token = Str::random(60);

        CaregiverSession::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        CaregiverSession::create([
            'id' => $token,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(120),
            'last_used_at' => now(),
        ]);

        return response()->json([
            'message' => 'Login Google perawat berhasil',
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
     *     path="/api/caregiver/logout",
     *     tags={"Caregiver - Auth"},
     *     summary="Logout perawat",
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

        $session = CaregiverSession::where('id', $token)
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
            'message' => 'Logout perawat berhasil',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/caregiver/forgot-password",
     *     tags={"Caregiver - Auth"},
     *     summary="Kirim link reset password perawat",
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
     *     path="/api/caregiver/reset-password",
     *     tags={"Caregiver - Auth"},
     *     summary="Reset password perawat",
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
                'message' => 'Password perawat berhasil direset',
            ]);
        }

        return response()->json([
            'message' => 'Token reset password tidak valid atau kedaluwarsa',
        ], 422);
    }
}
