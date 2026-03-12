<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuGroupRequest;
use App\Http\Requests\Menu\MenuItemRequest;
use App\Http\Resources\MenuGroupResource;
use App\Http\Resources\MenuItemResource;
use App\Models\MenuGroup;
use App\Models\MenuItem;
use App\Models\Role;
use App\Repositories\MenuRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminMenuController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MenuRepository $repository
    ) {}

    // ==================== MENU GROUP ====================

    public function indexGroup(): JsonResponse
    {
        $groups = $this->repository->allGroups();

        return $this->success(
            'Daftar menu group berhasil diambil.',
            MenuGroupResource::collection($groups)->resolve()
        );
    }

    public function storeGroup(MenuGroupRequest $request): JsonResponse
    {
        $group = $this->repository->storeGroup($request->validated());

        return $this->success(
            'Menu group berhasil ditambahkan.',
            new MenuGroupResource($group),
            201
        );
    }

    public function updateGroup(MenuGroupRequest $request, MenuGroup $group): JsonResponse
    {
        $updated = $this->repository->updateGroup($group, $request->validated());

        return $this->success(
            'Menu group berhasil diperbarui.',
            new MenuGroupResource($updated)
        );
    }

    public function destroyGroup(MenuGroup $group): JsonResponse
    {
        $this->repository->destroyGroup($group);

        return $this->success('Menu group berhasil dihapus.');
    }

    // ==================== MENU ITEM ====================

    public function indexItem(MenuGroup $group): JsonResponse
    {
        $items = $this->repository->allItems($group);

        return $this->success(
            'Daftar menu item berhasil diambil.',
            MenuItemResource::collection($items)->resolve()
        );
    }

    public function storeItem(MenuItemRequest $request, MenuGroup $group): JsonResponse
    {
        $item = $this->repository->storeItem($group, $request->validated());

        return $this->success(
            'Menu item berhasil ditambahkan.',
            new MenuItemResource($item),
            201
        );
    }

    public function updateItem(MenuItemRequest $request, MenuGroup $group, MenuItem $item): JsonResponse
    {
        $updated = $this->repository->updateItem($item, $request->validated());

        return $this->success(
            'Menu item berhasil diperbarui.',
            new MenuItemResource($updated)
        );
    }

    public function destroyItem(MenuGroup $group, MenuItem $item): JsonResponse
    {
        $this->repository->destroyItem($item);

        return $this->success('Menu item berhasil dihapus.');
    }

    // ==================== ROLES ====================

    public function getRoles(): JsonResponse
    {
        $roles = Role::active()->get();

        return $this->success('Daftar role berhasil diambil.', $roles);
    }
}