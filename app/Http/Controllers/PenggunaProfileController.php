<?php

namespace App\Http\Controllers;

use App\Repositories\PenggunaRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserSession;
use App\Http\Requests\Pengguna\PenggunaUpdateProfileRequest;
use App\Http\Requests\Pengguna\PenggunaUpdatePhotoRequest;
use App\Http\Requests\Pengguna\PenggunaDeleteAccountRequest;
use App\Http\Requests\Pengguna\PenggunaChangePasswordRequest;
use Illuminate\Support\Facades\Hash;

class PenggunaProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PenggunaRepository $repository
    ) {}

    /**
     * @OA\Get(
     *     path="/api/pengguna/profile",
     *     tags={"User - Profile"},
     *     summary="Profil user yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success('Profil berhasil diambil', [
            'id'                => $user->id,
            'name'              => $user->name,
            'username'          => $user->username,
            'email'             => $user->email,
            'phone'             => $user->phone,
            'role'              => $user->role,
            'birth_place'       => $user->birth_place,
            'birth_date'        => $user->birth_date,
            'gender'            => $user->gender,
            'auth_provider'     => $user->auth_provider,
            'profile_photo_url' => $user->profile_photo_path
                ? asset('storage/' . $user->profile_photo_path)
                : null,
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/pengguna/profile",
     *     tags={"User - Profile"},
     *     summary="Update profil user yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="birth_place", type="string"),
     *             @OA\Property(property="birth_date", type="string", format="date"),
     *             @OA\Property(property="gender", type="string", enum={"male","female"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function update(PenggunaUpdateProfileRequest $request): JsonResponse
    {
        $user    = $request->user();
        $updated = $this->repository->update($user, $request->validated());

        return $this->success('Informasi Pribadi Berhasil Diubah', [
            'id'                => $updated->id,
            'name'              => $updated->name,
            'username'          => $updated->username,
            'email'             => $updated->email,
            'phone'             => $updated->phone,
            'role'              => $updated->role,
            'birth_place'       => $updated->birth_place,
            'birth_date'        => $updated->birth_date,
            'gender'            => $updated->gender,
            'profile_photo_url' => $updated->profile_photo_path
                ? asset('storage/' . $updated->profile_photo_path)
                : null,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/profile/photo",
     *     tags={"User - Profile"},
     *     summary="Update foto profil user yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"photo"},
     *                 @OA\Property(property="photo", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updatePhoto(PenggunaUpdatePhotoRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            $path = $request->file('photo')->store('profile-photos', 'public');
        } catch (\Exception $e) {
            return $this->error('Gagal mengupload foto.', null, 500);
        }

        $updated = $this->repository->updatePhoto($user, $path);

        return $this->success('Foto profil berhasil diperbarui', [
            'profile_photo_url' => asset('storage/' . $updated->profile_photo_path),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/pengguna/profile/photo",
     *     tags={"User - Profile"},
     *     summary="Hapus foto profil pengguna",
     *     description="Menghapus foto profil pengguna yang sedang login dan mereset ke foto default.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Foto profil berhasil dihapus",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Foto profil berhasil dihapus")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Token tidak valid"),
     *     @OA\Response(response=404, description="Foto profil tidak ditemukan")
     * )
     */

    public function deletePhoto(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->profile_photo_path) {
            return $this->error('Foto profil tidak ditemukan.', null, 404);
        }

        $updated = $this->repository->deletePhoto($user);

        return $this->success('Foto profil berhasil dihapus', [
            'profile_photo_url' => null,
        ]);
    }

    /**
 * @OA\Post(
 *     path="/api/pengguna/profile/change-password",
 *     tags={"User - Profile"},
 *     summary="Ubah kata sandi pengguna",
 *     description="Ubah kata sandi. Untuk akun lokal wajib mengisi sandi lama. Untuk akun Google tidak perlu.",
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"password","password_confirmation"},
 *             @OA\Property(property="current_password", type="string", example="OldPassword123!"),
 *             @OA\Property(property="password", type="string", example="NewPassword123!"),
 *             @OA\Property(property="password_confirmation", type="string", example="NewPassword123!")
 *         )
 *     ),
 *     @OA\Response(response=200, description="Kata sandi berhasil diubah"),
 *     @OA\Response(response=401, description="Sandi lama salah"),
 *     @OA\Response(response=422, description="Validasi gagal")
 * )
 */
    public function changePassword(PenggunaChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        // Akun lokal wajib verifikasi sandi lama
        if ($user->auth_provider !== 'google') {
            if (!Hash::check($request->input('current_password'), $user->password)) {
                return $this->error('Kata sandi lama tidak valid', null, 401);
            }
        }

        $this->repository->changePassword($user, $request->input('password'));

        return $this->success('Kata sandi berhasil diubah.');
    }

    /**
     * @OA\Delete(
     *     path="/api/pengguna/account",
     *     tags={"User - Profile"},
     *     summary="Hapus akun user yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroy(PenggunaDeleteAccountRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->auth_provider === 'local' || is_null($user->auth_provider)) {
            if (!$request->filled('password')) {
                return $this->error('Password wajib diisi untuk menghapus akun.', null, 422);
            }

            if (!Hash::check($request->input('password'), $user->password)) {
                return $this->error('Password yang kamu masukkan salah.', null, 401);
            }
        }

        DB::transaction(function () use ($user) {
            UserSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $this->repository->destroy($user);
        });

        return $this->success('Akun Berhasil Dihapus');
    }
}