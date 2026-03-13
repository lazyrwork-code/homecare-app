<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\AssignRoleRequest;
use App\Http\Requests\Role\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Repositories\RoleRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRoleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RoleRepository $repository
    ) {}

    // Daftar semua role
    public function index(): JsonResponse
    {
        $roles = $this->repository->all();

        return $this->success(
            'Daftar role berhasil diambil.',
            RoleResource::collection($roles)->resolve()
        );
    }

    // Detail role + daftar user
    public function show(Role $role): JsonResponse
    {
        $role = $this->repository->find($role->id);

        return $this->success(
            'Detail role berhasil diambil.',
            new RoleResource($role)
        );
    }

    // Tambah role
    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->repository->store($request->validated());

        return $this->success(
            'Role berhasil ditambahkan.',
            new RoleResource($role),
            201
        );
    }

    // Update role
    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $updated = $this->repository->update($role, $request->validated());

        return $this->success(
            'Role berhasil diperbarui.',
            new RoleResource($updated)
        );
    }

    // Hapus role
    public function destroy(Role $role): JsonResponse
    {
        // Cek apakah role masih dipakai user
        if ($role->users()->count() > 0) {
            return $this->error(
                'Role tidak dapat dihapus karena masih digunakan oleh ' . $role->users()->count() . ' user.',
                null,
                422
            );
        }

        $this->repository->destroy($role);

        return $this->success('Role berhasil dihapus.');
    }

    // Assign role ke user
    public function assignRole(AssignRoleRequest $request): JsonResponse
    {
        $user = $this->repository->assignRole(
            $request->user_id,
            $request->role_id
        );

        return $this->success('Role berhasil diassign ke user.', [
            'user_id' => $user->id,
            'name'    => $user->name,
            'role_id' => $user->role_id,
        ]);
    }

    // Daftar user per role
    public function users(Role $role): JsonResponse
    {
        $users = $this->repository->getUsersByRole($role);

        return $this->success(
            'Daftar user berhasil diambil.',
            $users
        );
    }

    // Search user untuk dropdown assign role
    public function searchUsers(Request $request): JsonResponse
    {
        $keyword = $request->query('q', '');

        $users = \App\Models\User::with('role')
            ->where('name', 'like', "%{$keyword}%")
            ->orWhere('email', 'like', "%{$keyword}%")
            ->limit(10)
            ->get(['id', 'name', 'email', 'role', 'role_id']);

        return $this->success('Daftar user berhasil diambil.', $users);
    }
}