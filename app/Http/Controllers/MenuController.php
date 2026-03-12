<?php

namespace App\Http\Controllers;

use App\Models\MenuGroup;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $groups = MenuGroup::with([
            'items.subItems.roles',
            'items.subItems.userOverrides',
            'items.roles',
            'items.userOverrides',
        ])
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        $groups->transform(function ($group) use ($user) {
            $group->items->transform(function ($item) use ($user) {
                if ($item->subItems->isNotEmpty()) {
                    $item->setRelation('subItems', $item->subItems->filter(
                        fn($sub) => $this->canAccess($sub, $user)
                    )->values());
                }
                return $item;
            });

            $group->items = $group->items->filter(function ($item) use ($user) {
                if ($item->subItems->isNotEmpty()) {
                    return $item->subItems->count() > 0;
                }
                return $this->canAccess($item, $user);
            })->values();

            return $group;
        });

        $groups = $groups->filter(fn($g) => $g->items->count() > 0)->values();

        return response()->json($groups);
    }

    private function canAccess($item, $user): bool
    {
        // Cek user override DULU sebelum apapun
        if ($user) {
            $override = $item->userOverrides->firstWhere('id', $user->id);
            if ($override) {
                return (bool) $override->pivot->is_allowed;
            }
        }

        // Tidak ada role di-assign → semua bisa akses
        if ($item->roles->isEmpty()) {
            return true;
        }

        // Belum login → tidak bisa akses item restricted
        if (!$user) {
            return false;
        }

        // Fallback ke role
        return $item->roles->contains('id', $user->role_id);
    }
}