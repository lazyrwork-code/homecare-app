<?php

namespace App\Http\Controllers;

use App\Models\UserSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


class PenggunaProfileController extends Controller
{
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

    /**
     * @OA\Get(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Detail user (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function showById(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'user' => $this->formatProfile($user),
        ]);
    }

    public function showMe(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'user' => $this->formatProfile($user),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Hapus user (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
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

    /**
     * @OA\Put(
     *     path="/api/admin/users/{id}",
     *     tags={"Admin - Users"},
     *     summary="Update user (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="birth_place", type="string"),
     *             @OA\Property(property="birth_date", type="string", format="date"),
     *             @OA\Property(property="gender", type="string", enum={"male","female"}),
     *             @OA\Property(property="password", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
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
            'status'     => ['sometimes', 'in:active,inactive'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->fill($validated);
        if (array_key_exists('status', $validated)) {
            if ($validated['status'] === 'inactive') {
                $user->status = 'inactive';
            }
        }
        $user->save();

        if (array_key_exists('status', $validated) && $validated['status'] === 'inactive') {
            \App\Models\UserSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'user'    => $this->formatProfile($user),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}/photo",
     *     tags={"Admin - Users"},
     *     summary="Update foto profil user (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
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
    
    /**
     * @OA\Post(
     *     path="/api/admin/admins",
     *     tags={"Admin - Admins"},
     *     summary="Tambah admin baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","username","password","password_confirmation"},
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="username", type="string"),
     *             @OA\Property(property="password", type="string"),
     *             @OA\Property(property="password_confirmation", type="string"),
     *             @OA\Property(property="phone", type="string"),
     *             @OA\Property(property="birth_place", type="string"),
     *             @OA\Property(property="birth_date", type="string", format="date"),
     *             @OA\Property(property="gender", type="string", enum={"male","female"})
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function storeAdmin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'unique:users,email'],
            'username' => ['required','string','min:3','max:50','alpha_dash','unique:users,username'],
            'password'   => ['required', 'string', 'min:8', 'confirmed'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'birth_place'=> ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'gender'     => ['nullable', 'in:male,female'],
        ]);

        $user = User::create([
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'username'          => $validated['username'],
            'password'          => Hash::make($validated['password']),
            'role'              => 'admin',
            'status'            => 'active',
            'phone'             => $validated['phone'] ?? null,
            'birth_place'       => $validated['birth_place'] ?? null,
            'birth_date'        => $validated['birth_date'] ?? null,
            'gender'            => $validated['gender'] ?? null,
            'email_verified_at' => now(),
        ]);

        return response()->json([
            'message' => 'Admin berhasil ditambahkan',
            'user'    => $this->formatProfile($user),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/users",
     *     tags={"Admin - Users"},
     *     summary="Daftar user (role: user)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(): JsonResponse
    {
        $users = User::where('role', 'pengguna')->get()->map(function (User $user) {
            $data = $this->formatProfile($user);

            if ($user->profile_photo_path) {
                $data['profile_photo_url'] = asset('storage/'.$user->profile_photo_path);
            }

            return $data;
        });

        return response()->json(['users' => $users]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/admins",
     *     tags={"Admin - Admins"},
     *     summary="Daftar admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function indexAdmins(): JsonResponse
    {
        $users = User::where('role', 'admin')->get()->map(function (User $user) {
            $data = $this->formatProfile($user);

            if ($user->profile_photo_path) {
                $data['profile_photo_url'] = asset('storage/'.$user->profile_photo_path);
            }

            return $data;
        });

        return response()->json(['users' => $users]);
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
     *             @OA\Property(property="gender", type="string", enum={"male","female"}),
     *             @OA\Property(property="status", type="string", enum={"active","inactive"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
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
        if (array_key_exists('status', $validated)) {
            $user->status = $validated['status'];
        }
        $user->save();

        $session->last_used_at = now();
        $session->save();

        if (array_key_exists('status', $validated) && $validated['status'] === 'inactive') {
            \App\Models\UserSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'profile' => $this->formatProfile($user),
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

    /**
     * @OA\Delete(
     *     path="/api/pengguna/account",
     *     tags={"User - Profile"},
     *     summary="Hapus akun user yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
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
            if ($profile && $profile->profile_photo_path) {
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
