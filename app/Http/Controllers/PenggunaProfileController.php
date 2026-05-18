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

    public function updateFcmToken(Request $request): JsonResponse
    {
        $request->validate([
            'fcm_token' => 'required|string',
        ]);

        $request->user()->update([
            'fcm_token' => $request->fcm_token,
        ]);

        return $this->success('FCM token berhasil diperbarui');
    }

    public function updatePhoto(PenggunaUpdatePhotoRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            // Handle base64 (dari kamera mobile)
            if (!$request->hasFile('photo') && $request->input('photo')) {
                $base64 = $request->input('photo');

                // Hapus prefix "data:image/jpeg;base64," kalau ada
                $base64 = preg_replace('#^data:image/\w+;base64,#i', '', $base64);
                $decoded = base64_decode($base64);

                if (!$decoded) {
                    return $this->error('Format foto tidak valid.', null, 422);
                }

                $filename = 'profile-photos/' . $user->id . '_' . time() . '.jpg';
                \Storage::disk('public')->put($filename, $decoded);
                $path = $filename;

            // Handle file biasa (dari galeri)
            } elseif ($request->hasFile('photo')) {
                $path = $request->file('photo')->store('profile-photos', 'public');

            } else {
                return $this->error('Foto tidak ditemukan.', null, 422);
            }

        } catch (\Exception $e) {
            return $this->error('Gagal mengupload foto: ' . $e->getMessage(), null, 500);
        }

        $updated = $this->repository->updatePhoto($user, $path);

        return $this->success('Foto profil berhasil diperbarui', [
            'profile_photo_url' => asset('storage/' . $updated->profile_photo_path),
        ]);
    }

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