<?php

namespace App\Repositories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository
{
    // ==================== ROLE ====================

    public function all(): Collection
    {
        return Role::withCount('users')->orderBy('id')->get();
    }

    public function find(int $id): ?Role
    {
        return Role::withCount('users')->with('users')->findOrFail($id);
    }

    public function store(array $data): Role
    {
        return Role::create($data);
    }

    public function update(Role $role, array $data): Role
    {
        $role->update($data);
        return $role->fresh();
    }

    public function destroy(Role $role): void
    {
        $role->delete();
    }

    // ==================== ASSIGN ROLE ====================

    public function assignRole(int $userId, int $roleId): User
    {
        $user = User::findOrFail($userId);
        $user->update(['role_id' => $roleId]);
        return $user->fresh();
    }

    public function getUsersByRole(Role $role): Collection
    {
        return $role->users()->get(['id', 'name', 'email', 'role', 'role_id']);
    }
}