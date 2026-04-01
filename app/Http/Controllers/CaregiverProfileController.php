<?php

namespace App\Http\Controllers;

use App\Http\Requests\Caregiver\CaregiverPhotoUpdateRequest;
use App\Http\Requests\Caregiver\CaregiverProfileUpdateRequest;
use App\Http\Resources\CaregiverResource;
use App\Repositories\CaregiverRepository;
use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class CaregiverProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverRepository $repository
    ) {}

    // -------------------------------------------------------
    // Show
    // -------------------------------------------------------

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
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');
        $profile = CaregiverProfile::with(['user', 'documents'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $session->last_used_at = now();
        $session->save();

        return $this->success('Profil perawat berhasil diambil.', new CaregiverResource($profile));
    }

    // -------------------------------------------------------
    // Update
    // -------------------------------------------------------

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
    public function update(CaregiverProfileUpdateRequest $request): JsonResponse
    {
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');
        $profile = CaregiverProfile::with(['user', 'documents'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $validated = $request->validated();

        // Update user fields
        foreach (['name', 'birth_place', 'birth_date', 'gender', 'status'] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->$field = $validated[$field];
            }
        }
        $user->save();

        // Update profile fields
        $profile->fill(
            collect($validated)->except(['name', 'birth_place', 'birth_date', 'gender'])->toArray()
        );
        $profile->save();

        $session->last_used_at = now();
        $session->save();

        // Revoke semua sesi kalau status jadi inactive
        if (($validated['status'] ?? null) === 'inactive') {
            CaregiverSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        return $this->success('Profil perawat berhasil diperbarui.', new CaregiverResource($profile));
    }

    // -------------------------------------------------------
    // Update Photo
    // -------------------------------------------------------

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
    public function updatePhoto(CaregiverPhotoUpdateRequest $request): JsonResponse
    {
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');
        $profile = CaregiverProfile::with(['user', 'documents'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($profile->profile_photo_path) {
            Storage::disk('public')->delete($profile->profile_photo_path);
        }

        $profile->profile_photo_path = $request->file('photo_profile')->store('nurse-photos', 'public');
        $profile->save();

        $session->last_used_at = now();
        $session->save();

        return $this->success('Foto profil perawat berhasil diperbarui.', new CaregiverResource($profile));
    }

    // -------------------------------------------------------
    // Destroy
    // -------------------------------------------------------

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
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user    = $request->attributes->get('caregiver_user');
        $profile = CaregiverProfile::where('user_id', $user->id)->firstOrFail();

        $result = $this->repository->requestDelete($profile, $request->input('password'));

        if (isset($result['error'])) {
            return $this->error($result['error'], null, $result['status']);
        }

        return $this->success($result['message']);
    }

    // -------------------------------------------------------
    // Private Helper
    // -------------------------------------------------------

    private function deleteProfileFiles(CaregiverProfile $profile): void
    {
        foreach (['document_path', 'profile_photo_path', 'ktp_photo_path'] as $field) {
            if ($profile->$field) {
                Storage::disk('public')->delete($profile->$field);
            }
        }
    }
}