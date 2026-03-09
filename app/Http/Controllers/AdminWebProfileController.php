<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Http\Resources\AdminResource;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminWebProfileController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/admins",
     *     tags={"Admin - Admins"},
     *     summary="Daftar semua admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(): JsonResponse
    {
        $admins = User::admins()->get();

        return response()->json([
            'admins' => AdminResource::collection($admins),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/admins",
     *     tags={"Admin - Admins"},
     *     summary="Tambah admin baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function store(StoreAdminRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $admin = User::create([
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
            'phone_verified_at' => now(),
            'role_id'           => '2',
        ]);

        return response()->json([
            'message' => 'Admin berhasil ditambahkan',
            'admin'   => new AdminResource($admin),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/admins/{id}",
     *     tags={"Admin - Admins"},
     *     summary="Detail admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $admin = User::admins()->findOrFail($id);

        return response()->json([
            'admin' => new AdminResource($admin),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/admins/{id}",
     *     tags={"Admin - Admins"},
     *     summary="Update data admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function update(UpdateAdminRequest $request, int $id): JsonResponse
    {
        $admin = User::admins()->findOrFail($id);

        $validated = $request->validated();

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $admin->fill($validated);
        $admin->save();

        return response()->json([
            'message' => 'Profil admin berhasil diperbarui',
            'admin'   => new AdminResource($admin),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/admins/{id}/photo",
     *     tags={"Admin - Admins"},
     *     summary="Update foto profil admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updatePhoto(Request $request, int $id): JsonResponse
    {
        $admin = User::admins()->findOrFail($id);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        try {
            $path = $request->file('photo')->store('profile-photos', 'public');
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal mengupload foto'], 500);
        }

        if ($admin->profile_photo_path) {
            Storage::disk('public')->delete($admin->profile_photo_path);
        }

        $admin->profile_photo_path = $path;
        $admin->save();

        return response()->json([
            'message' => 'Foto profil admin berhasil diperbarui',
            'admin'   => new AdminResource($admin),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/admins/{id}",
     *     tags={"Admin - Admins"},
     *     summary="Hapus admin",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $admin = User::admins()->findOrFail($id);

        DB::transaction(function () use ($admin) {
            UserSession::where('user_id', $admin->id)->delete();

            if ($admin->profile_photo_path) {
                Storage::disk('public')->delete($admin->profile_photo_path);
            }

            $admin->delete();
        });

        return response()->json([
            'message' => 'Admin berhasil dihapus',
        ]);
    }
}