<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use App\Interfaces\PenggunaRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PenggunaRepository implements PenggunaRepositoryInterface
{
    private function regionId(): ?int
    {
        return auth()->user()?->region_id;
    }

    public function all(): Collection
    {
        return User::pengguna()
            // ->withTrashed()
            ->latest('updated_at')
            // ->when($this->regionId(), fn($q) => $q->where('region_id', $this->regionId()))
            ->get();
    }

    public function allTrashed(): Collection
    {
        return User::onlyTrashed()
            ->latest('deleted_at')
            ->get()
            ->each(fn($user) => $user->append('role_name'));
    }

public function restore(int $id): ?User
{
    $user = User::onlyTrashed()->find($id);

    if (!$user) return null;

    $user->status = 'inactive';
    $user->save();

    $user->restore();

    if ($user->caregiverProfile) {
        $user->caregiverProfile->status = 'inactive';
        $user->caregiverProfile->save();
    }

    return $user->fresh();
}

    public function forceDelete(int $id): bool
    {
        $user = User::onlyTrashed()->find($id);

        if (!$user) return false;

        // Hapus foto profil jika ada
        if (
            $user->profile_photo_path &&
            $user->profile_photo_path !== 'images/user/default.png'
        ) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->forceDelete();

        return true;
    }

    public function findTrashed(int $id): ?User
    {
        return User::onlyTrashed()
            ->find($id);
    }

    public function find(int $id): ?User
    {
        return User::pengguna()
            ->withTrashed()
            // ->when($this->regionId(), fn($q) => $q->where('region_id', $this->regionId()))
            ->find($id);
    }

    public function store(array $validated, array $files = []): User
    {
        $roleId = Role::where('slug', 'user')->value('id');

        return User::create([
            'name'               => $validated['name'],
            'email'              => $validated['email'] ?? null,
            'phone'              => $validated['phone'],
            'gender'             => $validated['gender'] ?? null,
            'birth_place'        => $validated['birth_place'] ?? null,
            'birth_date'         => $validated['birth_date'] ?? null,
            'password'           => Hash::make($validated['password']),
            'role'               => 'pengguna',
            'role_id'            => $roleId,
            'status'             => 'active',
            'email_verified_at'  => now(),
            'phone_verified_at'  => now(),
            'region_id'          => $this->regionId(),
            'profile_photo_path' => isset($files['photo_profile'])
                ? $files['photo_profile']->store('user-photos', 'public')
                : 'images/user/default.png',
        ]);
    }

    public function update(User $user, array $validated, array $files = []): User
    {
        foreach (['name', 'email', 'phone', 'gender', 'birth_place', 'birth_date', 'status'] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->$field = $validated[$field];
            }
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if (isset($files['photo'])) {
            if (
                $user->profile_photo_path &&
                $user->profile_photo_path !== 'images/user/default.png'
            ) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = $files['photo']->store('user-photos', 'public');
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

    public function changePassword(User $user, string $newPassword): void
    {
        $user->password = Hash::make($newPassword);
        $user->save();
    }

    public function deletePhoto(User $user): User
    {
        if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $user->update(['profile_photo_path' => 'images/user/default.png']);

        return $user->fresh();
    }

    public function destroy(User $user): void
    {
        $user->status = 'deleted';
        $user->save();

        $user->delete();
    }
}