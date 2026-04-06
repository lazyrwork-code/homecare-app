<?php

namespace App\Repositories;

use App\Models\MenuGroup;
use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository
{
    // ==================== MENU GROUP ====================

    public function allGroups(): Collection
    {
        return MenuGroup::with(['items' => function ($q) {
            $q->whereNull('parent_id')
              ->with(['subItems.roles', 'roles'])
              ->orderBy('order');
        }])->orderBy('order')->get();
    }

    public function storeGroup(array $data): MenuGroup
    {
        return MenuGroup::create($data);
    }

    public function updateGroup(MenuGroup $group, array $data): MenuGroup
    {
        $group->update($data);
        return $group->fresh();
    }

    public function destroyGroup(MenuGroup $group): void
    {
        $group->delete();
    }

    // ==================== MENU ITEM ====================

    public function allItems(MenuGroup $group): Collection
    {
        return $group->items()->whereNull('parent_id')
            ->with(['subItems.roles', 'roles'])
            ->orderBy('order')
            ->get();
    }

    public function storeItem(MenuGroup $group, array $data): MenuItem
    {
        $item = MenuItem::create([
            ...$data,
            'menu_group_id' => $group->id,
        ]);

        if (!empty($data['role_ids'])) {
            $item->roles()->sync($data['role_ids']);
        }

        return $item->load(['roles', 'subItems']);
    }

    public function updateItem(MenuItem $item, array $data): MenuItem
    {
        $item->update($data);
        $item->roles()->sync($data['role_ids'] ?? []);
        return $item->fresh(['roles', 'subItems']);
    }

    public function destroyItem(MenuItem $item): void
    {
        $item->delete();
    }

    // ==================== AKSES PER ROLE ====================

    public function getMenuForRole(int $roleId): Collection
    {
        return MenuGroup::with(['items' => function ($q) use ($roleId) {
            $q->whereNull('parent_id')
              ->with([
                  'roles' => function ($r) use ($roleId) {
                      $r->where('role.id', $roleId);
                  },
                  'subItems' => function ($s) use ($roleId) {
                      $s->with(['roles' => function ($r) use ($roleId) {
                          $r->where('role.id', $roleId);
                      }]);
                  }
              ])
              ->orderBy('order');
        }])->orderBy('order')->get();
    }

    public function getAccessibleMenuForUser(int $roleId, bool $isSuperadmin = false): Collection
    {
        return MenuGroup::with(['items' => function ($q) use ($roleId, $isSuperadmin) {
            $q->whereNull('parent_id')
              ->where('is_active', true)
              ->when(!$isSuperadmin, function ($q) use ($roleId) {
                  $q->whereHas('roles', function ($r) use ($roleId) {
                      $r->where('role.id', $roleId)
                        ->whereJsonContains('permissions->read', true);
                  });
              })
              ->with([
                  'subItems' => function ($s) use ($roleId, $isSuperadmin) {
                      $s->where('is_active', true)
                        ->when(!$isSuperadmin, function ($s) use ($roleId) {
                            $s->whereHas('roles', function ($r) use ($roleId) {
                                $r->where('role.id', $roleId)
                                  ->whereJsonContains('permissions->read', true);
                            });
                        })
                        ->with(['roles' => function ($r) use ($roleId) {
                            $r->where('role.id', $roleId);
                        }]);
                  },
                  'roles' => function ($r) use ($roleId) {
                      $r->where('role.id', $roleId);
                  }
              ])
              ->orderBy('order');
        }])->orderBy('order')->get();
    }

    public function syncRolePermission(int $menuItemId, int $roleId, array $permissions): void
    {
        $item = MenuItem::findOrFail($menuItemId);
        $item->roles()->syncWithoutDetaching([
            $roleId => ['permissions' => json_encode($permissions)]
        ]);
        $item->roles()->updateExistingPivot($roleId, [
            'permissions' => json_encode($permissions)
        ]);
    }

    public function removeRoleFromItem(int $menuItemId, int $roleId): void
    {
        $item = MenuItem::findOrFail($menuItemId);
        $item->roles()->detach($roleId);
    }
}