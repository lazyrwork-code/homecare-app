<?php

namespace App\Http\Controllers;

use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CaregiverProfileController extends Controller
{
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

        $user->save();

        $profileData = $validated;
        unset($profileData['name'], $profileData['birth_place'], $profileData['birth_date'], $profileData['gender']);

        $profile->fill($profileData);
        $profile->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Profil perawat berhasil diperbarui',
            'profile' => $this->formatProfile($user, $profile),
        ]);
    }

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

    public function destroy(Request $request): JsonResponse
    {
        $result = $this->resolveUserFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$user, $session, $profile] = $result;

        DB::transaction(function () use ($user, $profile) {
            CaregiverSession::where('user_id', $user->id)->delete();

            if ($profile->document_path) {
                Storage::disk('public')->delete($profile->document_path);
            }

            if ($profile->profile_photo_path) {
                Storage::disk('public')->delete($profile->profile_photo_path);
            }

            if ($profile->ktp_photo_path) {
                Storage::disk('public')->delete($profile->ktp_photo_path);
            }

            $profile->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Akun perawat berhasil dihapus',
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
}
