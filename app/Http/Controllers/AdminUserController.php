<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    /**
     * Search users by name or email.
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->query('search', '');
        $limit  = $request->query('limit', 10);

        $users = User::query()
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })
            ->limit($limit)
            ->get()
            ->map(fn($user) => $this->formatUser($user));

        return response()->json([
            'users' => $users
        ]);
    }

    private function formatUser(User $user): array
    {
        $photoUrl = null;

        if ($user->profile_photo_path) {
            $photoUrl = asset('storage/' . $user->profile_photo_path);
        } else {
            // Cek di CaregiverProfile kalau tidak ada di User
            $caregiverProfile = \App\Models\CaregiverProfile::where('user_id', $user->id)->first();
            if ($caregiverProfile?->profile_photo_path) {
                $photoUrl = asset('storage/' . $caregiverProfile->profile_photo_path);
            }
        }

        return [
            'id'                => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'phone'             => $user->phone,
            'role'              => $user->role,
            'profile_photo_url' => $photoUrl
        ];
    }

    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }
}