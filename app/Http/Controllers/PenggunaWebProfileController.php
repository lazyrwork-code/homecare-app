<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengguna\UpdatePenggunaRequest;
use App\Http\Requests\Pengguna\StorePenggunaRequest;
use App\Http\Resources\PenggunaResource;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PenggunaWebProfileController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/pengguna",
     *     tags={"Admin - Pengguna"},
     *     summary="Daftar semua pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(): JsonResponse
    {
        $pengguna = User::pengguna()->get();

        return response()->json([
            'users' => PenggunaResource::collection($pengguna),
        ]);
    }

    public function store(StorePenggunaRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'username'          => $validated['username'],
            'phone'             => $validated['phone'],
            'password'          => Hash::make($validated['password']),
            'role'              => 'pengguna',
            'role_id'           => 3,
            'status'            => 'active',
            'birth_place'       => $validated['birth_place'] ?? null,
            'birth_date'        => $validated['birth_date'] ?? null,
            'gender'            => $validated['gender'] ?? null,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        return response()->json([
            'message' => 'Pengguna berhasil ditambahkan',
            'user'    => new PenggunaResource($user),
        ], 201);
    }
    
    /**
     * @OA\Get(
     *     path="/api/admin/pengguna/{id}",
     *     tags={"Admin - Pengguna"},
     *     summary="Detail pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function showById(int $id): JsonResponse
    {
        $user = User::pengguna()->findOrFail($id);

        return response()->json([
            'user' => new PenggunaResource($user),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/pengguna/{id}",
     *     tags={"Admin - Pengguna"},
     *     summary="Update data pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updateById(UpdatePenggunaRequest $request, int $id): JsonResponse
    {
        $user = User::pengguna()->findOrFail($id);

        $validated = $request->validated();

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->fill($validated);
        $user->save();

        return response()->json([
            'message' => 'Profil pengguna berhasil diperbarui',
            'user'    => new PenggunaResource($user),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/pengguna/{id}/photo",
     *     tags={"Admin - Pengguna"},
     *     summary="Update foto profil pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updatePhotoById(Request $request, int $id): JsonResponse
    {
        $user = User::pengguna()->findOrFail($id);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        try {
            $path = $request->file('photo')->store('profile-photos', 'public');
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal mengupload foto'], 500);
        }

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = $path;
        $user->save();

        return response()->json([
            'message' => 'Foto profil pengguna berhasil diperbarui',
            'user'    => new PenggunaResource($user),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/pengguna/{id}",
     *     tags={"Admin - Pengguna"},
     *     summary="Hapus pengguna",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroyById(int $id): JsonResponse
    {
        $user = User::pengguna()->findOrFail($id);

        DB::transaction(function () use ($user) {
            UserSession::where('user_id', $user->id)->delete();

            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->delete();
        });

        return response()->json([
            'message' => 'Pengguna berhasil dihapus',
        ]);
    }
}