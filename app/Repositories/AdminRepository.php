<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminRepository
{
    public function all(): Collection
    {
        return User::admins()->get();
    }

    public function find(int $id): ?User
    {
        return User::admins()->find($id);
    }

    public function store(array $validated, array $files = []): User
    {
        $roleId = Role::where('slug', 'admin')->value('id');

        return User::create([
            'name'               => $validated['name'],
            'email'              => $validated['email'] ?? null,
            'username'           => $validated['username'],
            'phone'              => $validated['phone'] ?? null,
            'password'           => Hash::make($validated['password']),
            'role'               => 'admin',
            'role_id'            => $roleId,
            'region_id'          => $validated['region_id'],
            'status'             => 'active',
            'birth_place'        => $validated['birth_place'] ?? null,
            'birth_date'         => $validated['birth_date'] ?? null,
            'gender'             => $validated['gender'] ?? null,
            'email_verified_at'  => now(),
            'phone_verified_at'  => now(),
            'profile_photo_path' => isset($files['photo'])
                ? $files['photo']->store('profile-photos', 'public')
                : 'images/user/default.png',
        ]);
    }

    public function update(User $admin, array $validated): User
    {
        foreach (['name', 'email', 'username', 'phone', 'birth_place', 'birth_date', 'gender'] as $field) {
            if (array_key_exists($field, $validated)) {
                $admin->$field = $validated[$field];
            }
        }

        if (!empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return $admin->fresh();
    }

    public function updatePhoto(User $admin, string $path): User
    {
        if ($admin->profile_photo_path && $admin->profile_photo_path !== 'images/user/user.png') {
            Storage::disk('public')->delete($admin->profile_photo_path);
        }

        $admin->profile_photo_path = $path;
        $admin->save();

        return $admin->fresh();
    }

    public function destroy(User $admin): void
    {
        DB::transaction(function () use ($admin) {
            if ($admin->profile_photo_path && $admin->profile_photo_path !== 'images/user/user.png') {
                Storage::disk('public')->delete($admin->profile_photo_path);
            }

            UserSession::where('user_id', $admin->id)->delete();

            $admin->delete();
        });
    }
}