<?php

namespace App\Http\Controllers;

use App\Models\UserSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'profile' => $this->formatProfile($user),
        ]);
    }

    public function showById(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'user' => $this->formatProfile($user),
        ]);
    }

    public function destroyById(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        DB::transaction(function () use ($user) {
            UserSession::where('user_id', $user->id)->delete();

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->delete();
        });

        return response()->json([
            'message' => 'Akun berhasil dihapus',
        ]);
    }

    public function updateById(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name'       => ['sometimes', 'string', 'max:255'],
            'phone'      => ['sometimes', 'nullable', 'string', 'max:20'],
            'birth_place'=> ['sometimes', 'nullable', 'string', 'max:255'],
            'birth_date' => ['sometimes', 'nullable', 'date'],
            'gender'     => ['sometimes', 'nullable', 'in:male,female'],
            'password'   => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->fill($validated);
        $user->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'user'    => $this->formatProfile($user),
        ]);
    }

    public function updatePhotoById(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $path = $request->file('photo')->store('profile-photos', 'public');

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = $path;
        $user->save();

        return response()->json([
            'message' => 'Foto profil berhasil diperbarui',
            'user'    => $this->formatProfile($user),
        ]);
    }
    public function index(): JsonResponse
    {
        $users = User::query()->get()->map(function (User $user) {
            $data = $this->formatProfile($user);

            if ($user->profile_photo_path) {
                $data['profile_photo_url'] = asset('storage/'.$user->profile_photo_path);
            }

            return $data;
        });

        return response()->json([
            'users' => $users,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'birth_place' => ['sometimes', 'string', 'max:255'],
            'birth_date' => ['sometimes', 'date'],
            'gender' => ['sometimes', 'in:male,female'],
            'status' => ['sometimes', 'in:active,inactive'],
        ], [
            'name.max' => 'Nama yang kamu masukkan terlalu panjang. Maksimal 255 karakter.',
            'phone.max' => 'Nomor telepon yang kamu masukkan terlalu panjang. Maksimal 20 karakter.',
            'gender.in' => 'Pilihan jenis kelamin tidak valid. Silakan pilih antara Laki-laki atau Perempuan.',
            'status.in' => 'Status yang kamu kirim tidak valid. Gunakan nilai active atau inactive.',
        ]);

        $user->fill($validated);
        $user->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'profile' => $this->formatProfile($user),
        ]);
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session] = $result;

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $file = $request->file('photo');

        $path = $file->store('profile-photos', 'public');

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = $path;
        $user->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Foto profil berhasil diperbarui',
            'profile' => $this->formatProfile($user),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user] = $result;

        DB::transaction(function () use ($user) {
            UserSession::where('user_id', $user->id)->delete();

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->delete();
        });

        return response()->json([
            'message' => 'Akun berhasil dihapus',
        ]);
    }

    private function resolveUserFromToken(Request $request)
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

        $user = $session->user;

        if (! $user) {
            return response()->json([
                'message' => 'User tidak ditemukan',
            ], 404);
        }

        return [$user, $session];
    }

    private function formatProfile(User $user): array
    {
        $photoUrl = null;

        if ($user->role === 'caregiver') {
            $profile = \App\Models\CaregiverProfile::where('user_id', $user->id)->first();
            if ($profile?->profile_photo_path) {
                $photoUrl = asset('storage/'.$profile->profile_photo_path);
            }
        } else {
            if ($user->profile_photo_path) {
                $photoUrl = asset('storage/'.$user->profile_photo_path);
            }
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'birth_place' => $user->birth_place,
            'birth_date' => $user->birth_date,
            'gender' => $user->gender,
            'profile_photo_url' => $photoUrl,
        ];
    }
}
