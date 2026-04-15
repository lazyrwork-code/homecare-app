<?php

namespace App\Http\Controllers;

use App\Http\Requests\Caregiver\CaregiverPhotoUpdateRequest;
use App\Http\Requests\Caregiver\CaregiverProfileUpdateRequest;
use App\Http\Requests\Caregiver\CaregiverChangePasswordRequest;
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
use App\Models\Address;
use App\Models\User;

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

        // Update profile fields (description & bidang_keahlian)
        foreach (['description', 'bidang_keahlian'] as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }
        $profile->save();

        // Update home address
        $homeAddressFields = ['home_province', 'home_city', 'home_district', 'home_sub_district', 'home_postal_code', 'home_street_address'];
        if (collect($homeAddressFields)->some(fn($f) => array_key_exists($f, $validated))) {
            $homeAddress = Address::find($profile->home_address);
            if ($homeAddress) {
                $homeAddress->update([
                    'province'       => $validated['home_province']       ?? $homeAddress->province,
                    'city'           => $validated['home_city']           ?? $homeAddress->city,
                    'district'       => $validated['home_district']       ?? $homeAddress->district,
                    'sub_district'   => $validated['home_sub_district']   ?? $homeAddress->sub_district,
                    'postal_code'    => $validated['home_postal_code']    ?? $homeAddress->postal_code,
                    'street_address' => $validated['home_street_address'] ?? $homeAddress->street_address,
                ]);
            } else {
                $homeAddress = Address::create([
                    'addressable_type' => User::class,
                    'addressable_id'   => $user->id,
                    'province'         => $validated['home_province']       ?? null,
                    'city'             => $validated['home_city']           ?? null,
                    'district'         => $validated['home_district']       ?? null,
                    'sub_district'     => $validated['home_sub_district']   ?? null,
                    'postal_code'      => $validated['home_postal_code']    ?? null,
                    'street_address'   => $validated['home_street_address'] ?? null,
                    'country'          => 'Indonesia',
                ]);
                $profile->home_address = $homeAddress->id;
                $profile->save();
            }
        }

        // Update work address
        $workAddressFields = ['work_province', 'work_city', 'work_district', 'work_sub_district', 'work_postal_code', 'work_street_address'];
        if ($request->boolean('is_same_with_home')) {
            $homeAddress = Address::find($profile->home_address);
            $workAddress = Address::find($profile->work_address);
            $workAddressData = [
                'province'       => $homeAddress->province,
                'city'           => $homeAddress->city,
                'district'       => $homeAddress->district,
                'sub_district'   => $homeAddress->sub_district,
                'postal_code'    => $homeAddress->postal_code,
                'street_address' => $homeAddress->street_address,
                'country'        => $homeAddress->country,
            ];
            if ($workAddress) {
                $workAddress->update($workAddressData);
            } else {
                $workAddressData['addressable_type'] = User::class;
                $workAddressData['addressable_id'] = $user->id;
                $workAddress = Address::create($workAddressData);
                $profile->work_address = $workAddress->id;
                $profile->save();
            }
        } else {
            if (collect($workAddressFields)->some(fn($f) => array_key_exists($f, $validated))) {
                $workAddress = Address::find($profile->work_address);
                if ($workAddress) {
                    $workAddress->update([
                        'province'       => $validated['work_province']       ?? $workAddress->province,
                        'city'           => $validated['work_city']           ?? $workAddress->city,
                        'district'       => $validated['work_district']       ?? $workAddress->district,
                        'sub_district'   => $validated['work_sub_district']   ?? $workAddress->sub_district,
                        'postal_code'    => $validated['work_postal_code']    ?? $workAddress->postal_code,
                        'street_address' => $validated['work_street_address'] ?? $workAddress->street_address,
                    ]);
                } else {
                    $workAddress = Address::create([
                        'addressable_type' => User::class,
                        'addressable_id'   => $user->id,
                        'province'         => $validated['work_province']       ?? null,
                        'city'             => $validated['work_city']           ?? null,
                        'district'         => $validated['work_district']       ?? null,
                        'sub_district'     => $validated['work_sub_district']   ?? null,
                        'postal_code'      => $validated['work_postal_code']    ?? null,
                        'street_address'   => $validated['work_street_address'] ?? null,
                        'country'          => 'Indonesia',
                    ]);
                    $profile->work_address = $workAddress->id;
                    $profile->save();
                }
            }
        }

        $session->last_used_at = now();
        $session->save();

        return $this->success('Profil perawat berhasil diperbarui.', new CaregiverResource($profile->fresh(['user', 'documents'])));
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

    /**
     * @OA\Post(
     *     path="/api/caregiver/profile/change-password",
     *     tags={"Caregiver - Profile"},
     *     summary="Ubah kata sandi caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"current_password","password","password_confirmation"},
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
    public function changePassword(CaregiverChangePasswordRequest $request): JsonResponse
    {
        $user = $request->attributes->get('caregiver_user');

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return $this->error('Sandi lama yang kamu masukkan salah.', null, 401);
        }

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return $this->success('Kata sandi berhasil diubah.');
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