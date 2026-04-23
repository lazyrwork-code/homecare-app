<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    
    public function search(Request $request): JsonResponse
    {
        $search = $request->query('search', '');
        $limit  = $request->query('limit', 10);

        $users = User::query()
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })
            ->where('role_id', '3')
            ->limit($limit)
            ->get()
            ->map(fn($user) => $this->formatUser($user));

        return response()->json([
            'users' => $users
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id'                => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'phone'             => $user->phone,
            'role'              => $user->role,
            'profile_photo_url' => $user->profile_photo_url,
        ];
    }

    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function patientRelationships(): JsonResponse
    {
        return response()->json([
            'relationships' => \App\Models\PatientData::HUBUNGAN_LIST,
        ]);
    }
}
