<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Menu\MenuAccessRequest;
use App\Http\Resources\MenuAccessResource;
use App\Models\User;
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

    // Ambil semua menu + override untuk user tertentu
    public function show(User $user): JsonResponse
    {
        $groups    = $this->repository->allGroups();
        $overrides = $this->repository->getUserOverrides($user->id);

        return $this->success(
            'Data hak akses berhasil diambil.',
            new MenuAccessResource([
                'user'      => $user,
                'groups'    => $groups,
                'overrides' => $overrides,
                'role_id'   => $user->role_id, // <-- tambah ini
            ])
        );
    }

    // Set override untuk satu menu item
    public function update(MenuAccessRequest $request, User $user): JsonResponse
    {
        $this->repository->syncUserOverride(
            $user->id,
            $request->menu_item_id,
            $request->is_allowed
        );

        return $this->success('Hak akses berhasil diperbarui.');
    }

    // Reset semua override user
    public function reset(User $user): JsonResponse
    {
        $this->repository->clearUserOverrides($user->id);

        return $this->success('Semua override hak akses berhasil direset.');
    }

    // Search user untuk dropdown
    public function searchUsers(Request $request): JsonResponse
    {
        $keyword = $request->query('q', '');

        $users = User::where('name', 'like', "%{$keyword}%")
            ->orWhere('email', 'like', "%{$keyword}%")
            ->limit(10)
            ->get(['id', 'name', 'email', 'role']);

        return $this->success('Daftar user berhasil diambil.', $users);
    }
}