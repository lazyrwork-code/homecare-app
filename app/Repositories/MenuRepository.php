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
        return MenuGroup::with(['items.subItems.roles', 'items.roles'])
            ->orderBy('order')
            ->get();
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
        return $group->items()->with(['subItems.roles', 'roles'])->get();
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

    // ==================== USER OVERRIDE ====================

    public function getUserOverrides(int $userId): array
    {
        return MenuItem::whereHas('userOverrides', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })
        ->with(['userOverrides' => function ($q) use ($userId) {
            $q->where('user_id', $userId);
        }])
        ->get()
        ->mapWithKeys(fn($item) => [
            $item->id => $item->userOverrides->first()->pivot->is_allowed
                ? 'allowed'
                : 'blocked'
        ])
        ->toArray();
    }

    public function syncUserOverride(int $userId, int $menuItemId, ?bool $isAllowed): void
    {
        $item = MenuItem::findOrFail($menuItemId);

        if ($isAllowed === null) {
            // Hapus override → ikut role default
            $item->userOverrides()->detach($userId);
        } else {
            // Set override
            $item->userOverrides()->syncWithoutDetaching([
                $userId => ['is_allowed' => $isAllowed]
            ]);
            // Update kalau sudah ada
            $item->userOverrides()->updateExistingPivot($userId, ['is_allowed' => $isAllowed]);
        }
    }

    public function clearUserOverrides(int $userId): void
    {
        MenuItem::whereHas('userOverrides', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })->each(function ($item) use ($userId) {
            $item->userOverrides()->detach($userId);
        });
    }

}