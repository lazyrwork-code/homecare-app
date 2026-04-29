<?php

namespace App\Http\Controllers;

use App\Http\Requests\Caregiver\CaregiverPhotoUpdateRequest;
use App\Http\Requests\Caregiver\CaregiverProfileUpdateRequest;
use App\Http\Requests\Caregiver\CaregiverChangePasswordRequest;
use App\Http\Resources\CaregiverResource;
use App\Repositories\CaregiverRepository;
use App\Models\CaregiverProfile;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class CaregiverProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverRepository $repository
    ) {}

    // -------------------------------------------------------
    // Show
    // -------------------------------------------------------
    public function show(Request $request): JsonResponse
    {
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');

        $profile = Cache::remember('caregiver_profile_'.$user->id, 60 * 10, function () use ($user) {
            return CaregiverProfile::with(['user.region', 'documents', 'homeAddress', 'workAddress'])
                ->where('user_id', $user->id)
                ->firstOrFail();
        });
        // $profile = CaregiverProfile::with(['user.region', 'documents', 'homeAddress', 'workAddress'])
        //     ->where('user_id', $user->id)
        //     ->firstOrFail();

        $session->updateQuietly(['last_used_at' => now()]);

        return $this->success('Profil perawat berhasil diambil.', new CaregiverResource($profile));
    }

    // -------------------------------------------------------
    // Update
    // -------------------------------------------------------
    public function update(CaregiverProfileUpdateRequest $request): JsonResponse
    {
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');

        $profile   = CaregiverProfile::with(['user.region', 'documents', 'homeAddress', 'workAddress'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $validated = $request->validated();

        // Update profile fields
        foreach (['description', 'bidang_keahlian'] as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }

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
                $workAddressData['addressable_id']   = $user->id;
                $workAddress = Address::create($workAddressData);
                $profile->work_address = $workAddress->id;
            }
        } elseif (collect($workAddressFields)->some(fn($f) => array_key_exists($f, $validated))) {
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
            }
        }

        // Save sekali di akhir
        $profile->save();

        $session->updateQuietly(['last_used_at' => now()]);

        return $this->success('Profil perawat berhasil diperbarui.', new CaregiverResource($profile->fresh(['user.region', 'documents', 'homeAddress', 'workAddress'])));
    }

    // -------------------------------------------------------
    // Update Photo
    // -------------------------------------------------------
    public function updatePhoto(CaregiverPhotoUpdateRequest $request): JsonResponse
    {
        $user    = $request->attributes->get('caregiver_user');
        $session = $request->attributes->get('caregiver_session');

        $profile = CaregiverProfile::select(['id', 'user_id', 'profile_photo_path'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        try {
            // Hapus foto lama
            if ($profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }

            // Handle base64 (dari kamera mobile)
            if (!$request->hasFile('photo_profile') && $request->input('photo_profile')) {
                $base64  = preg_replace('#^data:image/\w+;base64,#i', '', $request->input('photo_profile'));
                $decoded = base64_decode($base64);

                if (!$decoded) {
                    return $this->error('Format foto tidak valid.', null, 422);
                }

                $filename = 'nurse-photos/' . $user->id . '_' . time() . '.jpg';
                Storage::disk('public')->put($filename, $decoded);
                $path = $filename;

            // Handle file biasa (dari galeri)
            } elseif ($request->hasFile('photo_profile')) {
                $path = $request->file('photo_profile')->store('nurse-photos', 'public');

            } else {
                return $this->error('Foto tidak ditemukan.', null, 422);
            }

            $profile->profile_photo_path = $path;
            $profile->save();

        } catch (\Exception $e) {
            return $this->error('Gagal mengupload foto: ' . $e->getMessage(), null, 500);
        }

        $session->updateQuietly(['last_used_at' => now()]);

        return $this->success('Foto profil perawat berhasil diperbarui.', new CaregiverResource($profile));
    }

    // public function updatePhoto(CaregiverPhotoUpdateRequest $request): JsonResponse
    // {
    //     $user    = $request->attributes->get('caregiver_user');
    //     $session = $request->attributes->get('caregiver_session');

    //     // Use select() to fetch only what's needed instead of full model
    //     $profile = CaregiverProfile::select(['id', 'user_id', 'profile_photo_path'])
    //         ->where('user_id', $user->id)
    //         ->firstOrFail();

    //     try {
    //         $oldPath  = $profile->profile_photo_path;
    //         $filename = 'nurse-photos/' . $user->id . '_' . time() . '.jpg';

    //         if (!$request->hasFile('photo_profile') && $request->input('photo_profile')) {
    //             // base64 path
    //             $base64  = preg_replace('#^data:image/\w+;base64,#i', '', $request->input('photo_profile'));
    //             $decoded = base64_decode($base64, true); // strict mode = faster + safer

    //             if (!$decoded) {
    //                 return $this->error('Format foto tidak valid.', null, 422);
    //             }

    //             Storage::disk('public')->put($filename, $decoded);
    //             $path = $filename;

    //         } elseif ($request->hasFile('photo_profile')) {
    //             $path = $request->file('photo_profile')->store('nurse-photos', 'public');

    //         } else {
    //             return $this->error('Foto tidak ditemukan.', null, 422);
    //         }

    //         // Single atomic DB update — skip model overhead with direct query
    //         CaregiverProfile::where('id', $profile->id)
    //             ->update(['profile_photo_path' => $path]);

    //         // Delete old photo AFTER responding — push to queue
    //         if ($oldPath) {
    //             Storage::disk('public')->delete($profile->profile_photo_path);
    //         }

    //         // Fire-and-forget session update — no need to wait for this
    //         \DB::table('caregiver_sessions')
    //             ->where('id', $session->id)
    //             ->update(['last_used_at' => now()]);

    //     } catch (\Exception $e) {
    //         return $this->error('Gagal mengupload foto: ' . $e->getMessage(), null, 500);
    //     }

    //     // Reload only what CaregiverResource needs
    //     $profile->refresh();

    //     return $this->success('Foto profil perawat berhasil diperbarui.', new CaregiverResource($profile));
    // }
    
    // -------------------------------------------------------
    // Change Password
    // -------------------------------------------------------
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