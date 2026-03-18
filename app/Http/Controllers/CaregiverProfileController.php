<?php

namespace App\Http\Controllers;

use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class CaregiverProfileController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/caregiver/profile",
     *     tags={"Caregiver - Profile"},
     *     summary="Profil perawat yang login",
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

        [$user, $session, $profile] = $result;

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'profile' => $this->formatProfile($user, $profile),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/caregivers",
     *     tags={"Admin - Caregivers"},
     *     summary="Daftar caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(): JsonResponse
    {
        $profiles = CaregiverProfile::with('user')->get()->map(function (CaregiverProfile $profile) {
            $user = $profile->user;

            $data = $this->formatProfile($user, $profile);

            if ($profile->document_path) {
                $data['document_path'] = asset('storage/'.$profile->document_path);
            }

            if ($profile->ktp_photo_path) {
                $data['ktp_photo_path'] = asset('storage/'.$profile->ktp_photo_path);
            }

            return $data;
        });

        return response()->json([
            'profiles' => $profiles,
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/caregiver/profile",
     *     tags={"Caregiver - Profile"},
     *     summary="Update profil perawat yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="nik", type="string"),
     *             @OA\Property(property="birth_place", type="string"),
     *             @OA\Property(property="birth_date", type="string", format="date"),
     *             @OA\Property(property="gender", type="string", enum={"male","female"}),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="home_address", type="string"),
     *             @OA\Property(property="work_address", type="string"),
     *             @OA\Property(property="profession", type="string"),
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

        [$user, $session, $profile] = $result;

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'nik' => ['sometimes', 'string', 'max:50'],
            'birth_place' => ['sometimes', 'string', 'max:255'],
            'birth_date' => ['sometimes', 'date'],
            'gender' => ['sometimes', 'in:male,female'],
            'description' => ['sometimes', 'string'],
            'home_address' => ['sometimes', 'string'],
            'work_address' => ['sometimes', 'string'],
            'profession' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);

        if (array_key_exists('name', $validated)) {
            $user->name = $validated['name'];
        }

        if (array_key_exists('birth_place', $validated)) {
            $user->birth_place = $validated['birth_place'];
        }

        if (array_key_exists('birth_date', $validated)) {
            $user->birth_date = $validated['birth_date'];
        }

        if (array_key_exists('gender', $validated)) {
            $user->gender = $validated['gender'];
        }
        if (array_key_exists('status', $validated)) {
            $user->status = $validated['status'];
        }
        if (array_key_exists('status', $validated)) {
            $user->status = $validated['status'];
        }

        $user->save();

        $profileData = $validated;
        unset($profileData['name'], $profileData['birth_place'], $profileData['birth_date'], $profileData['gender']);

        $profile->fill($profileData);
        $profile->save();

        $session->last_used_at = now();
        $session->save();

        if (array_key_exists('status', $validated) && $validated['status'] === 'inactive') {
            \App\Models\CaregiverSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        return response()->json([
            'message' => 'Profil perawat berhasil diperbarui',
            'profile' => $this->formatProfile($user, $profile),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/caregiver/profile/photo",
     *     tags={"Caregiver - Profile"},
     *     summary="Update foto profil perawat yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"photo_profile"},
     *                 @OA\Property(property="photo_profile", type="string", format="binary")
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

        [$user, $session, $profile] = $result;

        $request->validate([
            'photo_profile' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $file = $request->file('photo_profile');

        $path = $file->store('nurse-photos', 'public');

        if ($profile->profile_photo_path) {
            Storage::disk('public')->delete($profile->profile_photo_path);
        }

        $profile->profile_photo_path = $path;
        $profile->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Foto profil perawat berhasil diperbarui',
            'profile' => $this->formatProfile($user, $profile),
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

        $session = CaregiverSession::where('id', $token)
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

        $profile = CaregiverProfile::where('user_id', $user->id)->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Profil perawat tidak ditemukan',
            ], 404);
        }

        return [$user, $session, $profile];
    }

    private function formatProfile($user, CaregiverProfile $profile): array
    {
        $photoUrl = null;

        if ($profile->profile_photo_path) {
            $photoUrl = asset('storage/'.$profile->profile_photo_path);
        }

        return [
            'id' => $profile->id,
            'name' => $user->name,
            'email' => $user->email,
            'nik' => $profile->nik,
            'birth_place' => $user->birth_place,
            'birth_date' => $user->birth_date,
            'gender' => $user->gender,
            'description' => $profile->description,
            'home_address' => $profile->home_address,
            'work_address' => $profile->work_address,
            'profession' => $profile->profession,
            'status' => $profile->status,
            'profile_photo_url' => $photoUrl,
            'document_path' => $profile->document_path ? asset('storage/'.$profile->document_path) : null,
            'ktp_photo_path' => $profile->ktp_photo_path ? asset('storage/'.$profile->ktp_photo_path) : null,
        ];
    }

    /**
     * @OA\Get(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Detail caregiver (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function showById($id): JsonResponse
    {
        $profile = CaregiverProfile::with('user')->findOrFail($id);
        $user = $profile->user;

        $data = $this->formatProfile($user, $profile);

        return response()->json([
            'profile' => $data,
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/caregiver/account",
     *     tags={"Caregiver - Profile"},
     *     summary="Hapus akun perawat yang login",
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

        [$user, $session, $profile] = $result;

        DB::transaction(function () use ($user, $profile) {
            $this->deleteProfileFiles($profile);
            CaregiverSession::where('user_id', $user->id)->delete();
            $profile->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Akun perawat berhasil dihapus',
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Hapus caregiver (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroyById(int $id): JsonResponse
    {
        $profile = CaregiverProfile::with('user')->findOrFail($id);
        $user = $profile->user;

        DB::transaction(function () use ($user, $profile) {
            $this->deleteProfileFiles($profile);
            CaregiverSession::where('user_id', $user->id)->delete();
            $profile->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Akun perawat berhasil dihapus',
        ]);
    }

    private function deleteProfileFiles(CaregiverProfile $profile): void
    {
        foreach (['document_path', 'profile_photo_path', 'ktp_photo_path'] as $field) {
            if ($profile->$field) {
                Storage::disk('public')->delete($profile->$field);
            }
        }
    }

    /**
     * @OA\Put(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Update caregiver (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="nik", type="string"),
     *             @OA\Property(property="birth_place", type="string"),
     *             @OA\Property(property="birth_date", type="string", format="date"),
     *             @OA\Property(property="gender", type="string", enum={"male","female"}),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="home_address", type="string"),
     *             @OA\Property(property="work_address", type="string"),
     *             @OA\Property(property="profession", type="string"),
     *             @OA\Property(property="status", type="string", enum={"active","inactive"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updateById(Request $request, int $id): JsonResponse
    {
        $profile = CaregiverProfile::findOrFail($id);
        $user    = $profile->user;

        $validated = $request->validate([
            'name'        => ['sometimes', 'string', 'max:255'],
            'nik'         => ['sometimes', 'string', 'max:50'],
            'birth_place' => ['sometimes', 'string', 'max:255'],
            'birth_date'  => ['sometimes', 'date'],
            'gender'      => ['sometimes', 'in:male,female'],
            'description' => ['sometimes', 'nullable', 'string'],
            'home_address'        => ['sometimes', 'string'],
            'work_address'        => ['sometimes', 'nullable', 'string'],
            // 'work_fasyankes_id'   => ['sometimes', 'nullable', 'string'],
            // 'work_fasyankes_name' => ['sometimes', 'nullable', 'string'],
            // 'work_fasyankes_type' => ['sometimes', 'nullable', 'string'],
            'profession'  => ['sometimes', 'string', 'max:100'],
            'status'      => ['sometimes', 'in:active,inactive'],
            'password'    => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],

            // File uploads (opsional saat edit)
            'photo_profile' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'ktp'           => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'document'      => ['sometimes', 'nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        // Update user fields
        if (array_key_exists('name', $validated))        $user->name        = $validated['name'];
        if (array_key_exists('birth_place', $validated)) $user->birth_place = $validated['birth_place'];
        if (array_key_exists('birth_date', $validated))  $user->birth_date  = $validated['birth_date'];
        if (array_key_exists('gender', $validated))      $user->gender      = $validated['gender'];

        // Update password jika diisi
        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Update profile fields
        $profileFields = [
            'nik', 'description', 'home_address', 'work_address',
            // 'work_fasyankes_id', 'work_fasyankes_name', 'work_fasyankes_type',
            'profession',
        ];
        foreach ($profileFields as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }
        if (array_key_exists('status', $validated) && $validated['status'] === 'inactive') {
            $user->status = 'inactive';
            $profile->status = 'inactive';
        }

        // Handle foto profil
        if ($request->hasFile('photo_profile')) {
            if ($profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }
            $profile->profile_photo_path = $request->file('photo_profile')->store('nurse-photos', 'public');
        }

        // Handle foto KTP
        if ($request->hasFile('ktp')) {
            if ($profile->ktp_photo_path) {
                Storage::disk('public')->delete($profile->ktp_photo_path);
            }
            $profile->ktp_photo_path = $request->file('ktp')->store('nurse-ktp', 'public');
        }

        // Handle dokumen
        if ($request->hasFile('document')) {
            if ($profile->document_path) {
                Storage::disk('public')->delete($profile->document_path);
            }
            $profile->document_path = $request->file('document')->store('nurse-documents', 'public');
        }

        $profile->save();

        if (array_key_exists('status', $validated) && $validated['status'] === 'inactive') {
            \App\Models\CaregiverSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        return response()->json([
            'message' => 'Profil perawat berhasil diperbarui',
            'profile' => $this->formatProfile($user, $profile),
        ]);
    }
}
