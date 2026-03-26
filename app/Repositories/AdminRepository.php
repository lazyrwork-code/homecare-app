<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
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
        if (($validated['role']) == "cs") {
            $role = "admin";
        }

        $roleId = Role::where('slug', $role)->value('id');

        return User::create([
            'name'               => $validated['name'],
            'email'              => $validated['email'],
            'username'           => $validated['username'],
            'role'               => $validated['role'],
            'role_id'            => $roleId,
            'region_id'          => $validated['region_id'],
            'password'           => Hash::make($validated['password']),
            'status'             => 'active',
            'email_verified_at'  => now(),
            'profile_photo_path' => isset($files['photo'])
                ? $files['photo']->store('profile-photos', 'public')
                : 'images/user/default.png',
        ]);
    }

    public function update(User $admin, array $validated): User
    {
        foreach (['name', 'email', 'username', 'region_id'] as $field) {
            if (array_key_exists($field, $validated)) {
                $admin->$field = $validated[$field];
            }
        }

        if (array_key_exists('role', $validated)) {
            $admin->role    = $validated['role'];
            $admin->role_id = Role::where('slug', $validated['role'])->value('id');
        }

        if (!empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        $admin->save();

        return $admin->fresh();
    }

    public function updatePhoto(User $admin, string $path): User
    {
        if (
            $admin->profile_photo_path &&
            $admin->profile_photo_path !== 'images/user/default.png'
        ) {
            Storage::disk('public')->delete($admin->profile_photo_path);
        }

        $admin->profile_photo_path = $path;
        $admin->save();

        return $admin->fresh();
    }

    public function destroy(User $admin): void
    {
        $admin->status = 'inactive';
        $admin->save();

        $admin->delete();
    }
}