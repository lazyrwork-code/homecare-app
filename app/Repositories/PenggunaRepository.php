<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PenggunaRepository
{
    public function all(): Collection
    {
        return User::pengguna()->get();
    }

    public function find(int $id): ?User
    {
        return User::pengguna()->find($id);
    }

    public function store(array $validated, array $files = []): User
    {
        $roleId = Role::where('slug', 'user')->value('id');

        return User::create([
            'name'               => "-",
            'email'              => $validated['email'] ?? null,
            'phone'              => $validated['phone'],
            'password'           => Hash::make($validated['password']),
            'role'               => 'pengguna',
            'role_id'            => $roleId,
            'status'             => 'active',
            'email_verified_at'  => now(),
            'phone_verified_at'  => now(),
            'profile_photo_path' => isset($files['photo'])
                ? $files['photo']->store('user-photos', 'public')
                : 'images/user/default.png',
        ]);
    }

    public function update(User $user, array $validated): User
    {
        foreach (['name', 'phone', 'birth_place', 'birth_date', 'gender'] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->$field = $validated[$field];
            }
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return $user->fresh();
    }

    public function updatePhoto(User $user, string $path): User
    {
        if (
            $user->profile_photo_path &&
            $user->profile_photo_path !== 'images/user/default.png'
        ) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = $path;
        $user->save();

        return $user->fresh();
    }

    public function destroy(User $user): void
    {
        $user->status = 'inactive';
        $user->save();

        $user->delete();
    }
}