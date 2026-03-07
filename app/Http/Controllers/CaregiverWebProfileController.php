<?php

namespace App\Http\Controllers;

use App\Http\Requests\Caregiver\UpdateCaregiverRequest;
use App\Http\Resources\CaregiverResource;
use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CaregiverWebProfileController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/caregivers",
     *     tags={"Admin - Caregivers"},
     *     summary="Daftar semua caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(): JsonResponse
    {
        $profiles = CaregiverProfile::with('user')->get();

        return response()->json([
            'caregivers' => CaregiverResource::collection($profiles),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Detail caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function showById(int $id): JsonResponse
    {
        $profile = CaregiverProfile::with('user')->findOrFail($id);

        return response()->json([
            'caregiver' => new CaregiverResource($profile),
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Update caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function updateById(UpdateCaregiverRequest $request, int $id): JsonResponse
    {
        $profile  = CaregiverProfile::with('user')->findOrFail($id);
        $user     = $profile->user;
        $validated = $request->validated();

        // Update user fields
        if (array_key_exists('name', $validated))        $user->name        = $validated['name'];
        if (array_key_exists('birth_place', $validated)) $user->birth_place = $validated['birth_place'];
        if (array_key_exists('birth_date', $validated))  $user->birth_date  = $validated['birth_date'];
        if (array_key_exists('gender', $validated))      $user->gender      = $validated['gender'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Update profile fields
        foreach (['nik', 'description', 'home_address', 'work_address', 'profession', 'status'] as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }

        // Handle file uploads
        if ($request->hasFile('photo_profile')) {
            if ($profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }
            $profile->profile_photo_path = $request->file('photo_profile')->store('nurse-photos', 'public');
        }

        if ($request->hasFile('ktp')) {
            if ($profile->ktp_photo_path) {
                Storage::disk('public')->delete($profile->ktp_photo_path);
            }
            $profile->ktp_photo_path = $request->file('ktp')->store('nurse-ktp', 'public');
        }

        if ($request->hasFile('document')) {
            if ($profile->document_path) {
                Storage::disk('public')->delete($profile->document_path);
            }
            $profile->document_path = $request->file('document')->store('nurse-documents', 'public');
        }

        $profile->save();

        return response()->json([
            'message'   => 'Profil caregiver berhasil diperbarui',
            'caregiver' => new CaregiverResource($profile->fresh('user')),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/caregivers/{id}",
     *     tags={"Admin - Caregivers"},
     *     summary="Hapus caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroyById(int $id): JsonResponse
    {
        $profile = CaregiverProfile::with('user')->findOrFail($id);
        $user    = $profile->user;

        DB::transaction(function () use ($user, $profile) {
            $this->deleteProfileFiles($profile);
            CaregiverSession::where('user_id', $user->id)->delete();
            $profile->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Akun caregiver berhasil dihapus',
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

    public function getServices(int $id): JsonResponse
    {
        $profile  = CaregiverProfile::with('user')->findOrFail($id);
        $user     = $profile->user;

        $services    = \App\Models\Service::where('is_active', true)->get();
        $selectedIds = $user->services()->pluck('service_id')->toArray();

        return response()->json([
            'services'     => $services,
            'selected_ids' => $selectedIds,
        ]);
    }

    public function updateServices(Request $request, int $id): JsonResponse
    {
        $profile = CaregiverProfile::with('user')->findOrFail($id);
        $user    = $profile->user;

        $request->validate([
            'service_ids'   => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
        ]);

        $serviceIds = $request->service_ids ?? [];

        $user->services()->sync(
            collect($serviceIds)->mapWithKeys(fn($id) => [$id => ['is_active' => true]])
        );

        return response()->json(['message' => 'Layanan berhasil diupdate.']);
    }

}