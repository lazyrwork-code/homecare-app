<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\UserSession;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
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
            'name'               => $validated['name'],
            'email'              => $validated['email'] ?? null,
            'phone'              => $validated['phone'],
            'password'           => Hash::make($validated['password']),
            'role'               => 'pengguna',
            'role_id'            => $roleId,
            'status'             => 'active',
            'birth_place'        => $validated['birth_place'] ?? null,
            'birth_date'         => $validated['birth_date'] ?? null,
            'gender'             => $validated['gender'] ?? null,
            'email_verified_at'  => now(),
            'phone_verified_at'  => now(),
            'profile_photo_path' => isset($files['photo'])
                ? $files['photo']->store('user-photos', 'public')
                : 'images/user/default.png',
        ]);
    }

    public function update(User $user, array $validated): User
    {
        foreach (['name', 'email', 'username', 'phone', 'birth_place', 'birth_date', 'gender'] as $field) {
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
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->profile_photo_path = $path;
        $user->save();

        return $user->fresh();
    }

    public function destroy(User $user): void
    {
        DB::transaction(function () use ($user) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            UserSession::where('user_id', $user->id)->delete();

            $user->delete();
        });
    }
}