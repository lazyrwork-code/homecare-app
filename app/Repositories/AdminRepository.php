<?php

namespace App\Repositories;

use App\Interfaces\AdminRepositoryInterface;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminRepository implements AdminRepositoryInterface
{
    public function all(): Collection
    {
        return User::admins()
        // ->withTrashed()
        ->latest('updated_at')
        ->with('regions')
        ->get();
    }

    public function find(int $id): ?User
    {
        return User::whereIn('role_id', [1, 2])->withTrashed()->find($id);
    }

    public function findWithRegions(int $id): ?User
    {
        return User::whereIn('role_id', [1, 2])->withTrashed()->with('regions')->find($id);
    }

    public function store(array $validated, array $files = []): User
    {
        $roleId = Role::where('slug', 'admin')->value('id');

        $user = User::create([
            'name'               => $validated['name'],
            'email'              => $validated['email'],
            'username'           => $validated['username'],
            'role'               => $validated['role'],
            'role_id'            => $roleId,
            'region_id'          => $validated['region_id'] ?? null,
            'password'           => Hash::make($validated['password']),
            'status'             => 'active',
            'email_verified_at'  => now(),
            'profile_photo_path' => isset($files['photo_profile'])
                ? $files['photo_profile']->store('profile-photos', 'public')
                : 'images/user/default.png',
        ]);

        if (!empty($validated['region_id'])) {
            $user->regions()->sync([$validated['region_id']]);
        }

        return $user->fresh(['regions']);
    }

    public function update(User $admin, array $validated, array $files = []): User
    {
        foreach (['name', 'email', 'username', 'status'] as $field) {
            if (array_key_exists($field, $validated)) {
                $admin->$field = $validated[$field];
            }
        }

        if (array_key_exists('role', $validated)) {
            $admin->role = $validated['role'];
        }

        if (!empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }

        if (isset($files['photo'])) {
            if (
                $admin->profile_photo_path &&
                $admin->profile_photo_path !== 'images/user/default.png'
            ) {
                Storage::disk('public')->delete($admin->profile_photo_path);
            }
            $admin->profile_photo_path = $files['photo']->store('profile-photos', 'public');
        }

        if ($admin->role_id === 1) {
            if (array_key_exists('region_ids', $validated)) {
                $admin->regions()->sync($validated['region_ids'] ?? []);
                $admin->region_id = null;
            }
        } else {
            if (array_key_exists('region_id', $validated)) {
                $admin->region_id = $validated['region_id'];
                $admin->regions()->sync(
                    $validated['region_id'] ? [$validated['region_id']] : []
                );
            }
        }

        $admin->save();

        return $admin->fresh(['regions']);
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

        return $admin->fresh(['regions']);
    }

    public function destroy(User $admin): void
    {
        $admin->status = 'deleted';
        $admin->save();

        $admin->delete();
    }
}