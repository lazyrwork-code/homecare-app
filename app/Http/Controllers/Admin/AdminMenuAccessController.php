<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Role;
use App\Repositories\MenuRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMenuAccessController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MenuRepository $repository
    ) {}

    // Ambil semua role
    public function getRoles(): JsonResponse
    {
        $roles = Role::where('is_active', true)->get(['id', 'name', 'slug']);
        return $this->success('Daftar role berhasil diambil.', $roles);
    }

    // Ambil semua menu + permission untuk role tertentu
    public function show(Role $role): JsonResponse
    {
        $isSuperadmin = $role->slug === 'superadmin';
        $groups = $this->repository->getMenuForRole($role->id);

        $data = $groups->map(function ($group) use ($role, $isSuperadmin) {
            return [
                'id'    => $group->id,
                'title' => $group->title,
                'items' => $group->items->map(function ($item) use ($isSuperadmin) {
                    $pivot = $item->roles->first()?->pivot;
                    $perms = $this->resolvePermissions($pivot, $isSuperadmin);

                    return [
                        'id'          => $item->id,
                        'name'        => $item->name,
                        'path'        => $item->path,
                        'icon'        => $item->icon,
                        'permissions' => $perms,
                        'sub_items'   => $item->subItems->map(function ($sub) use ($isSuperadmin) {
                            $subPivot = $sub->roles->first()?->pivot;
                            return [
                                'id'          => $sub->id,
                                'name'        => $sub->name,
                                'path'        => $sub->path,
                                'permissions' => $this->resolvePermissions($subPivot, $isSuperadmin),
                            ];
                        }),
                    ];
                }),
            ];
        });

        return $this->success('Data hak akses berhasil diambil.', [
            'role'   => $role,
            'groups' => $data,
        ]);
    }

    // Update permission satu menu item untuk role
    public function update(Request $request, Role $role): JsonResponse
    {
        $request->validate([
            'menu_item_id'         => 'required|exists:menu_items,id',
            'permissions'          => 'required|array',
            'permissions.read'     => 'boolean',
            'permissions.create'   => 'boolean',
            'permissions.update'   => 'boolean',
            'permissions.delete'   => 'boolean',
            'permissions.download' => 'boolean',
        ]);

        $permissions = $request->permissions;

        // Kalau semua false → hapus dari tabel (menu tidak muncul)
        $hasAny = collect($permissions)->contains(true);

        if (!$hasAny) {
            $this->repository->removeRoleFromItem($request->menu_item_id, $role->id);
        } else {
            $this->repository->syncRolePermission($request->menu_item_id, $role->id, $permissions);
        }

        return $this->success('Hak akses berhasil diperbarui.');
    }

    // Reset semua permission role
    public function reset(Role $role): JsonResponse
    {
        MenuItem::all()->each(function ($item) use ($role) {
            $item->roles()->detach($role->id);
        });

        return $this->success('Semua hak akses role berhasil direset.');
    }

    private function resolvePermissions($pivot, bool $isSuperadmin): array
    {
        if ($isSuperadmin) {
            return [
                'read'     => true,
                'create'   => true,
                'update'   => true,
                'delete'   => true,
                'download' => true,
            ];
        }

        $perms = is_string($pivot?->permissions)
            ? json_decode($pivot->permissions, true)
            : ($pivot?->permissions ?? []);

        return [
            'read'     => (bool) ($perms['read']     ?? false),
            'create'   => (bool) ($perms['create']   ?? false),
            'update'   => (bool) ($perms['update']   ?? false),
            'delete'   => (bool) ($perms['delete']   ?? false),
            'download' => (bool) ($perms['download'] ?? false),
        ];
    }
}