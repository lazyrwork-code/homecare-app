<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuAccessResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $overrides = $this->resource['overrides'];
        $roleId    = $this->resource['role_id'];

        $groups = json_decode(
            json_encode(MenuGroupResource::collection($this->resource['groups'])->resolve()),
            true
        );

        return [
            'user'   => [
                'id'    => $this->resource['user']->id,
                'name'  => $this->resource['user']->name,
                'email' => $this->resource['user']->email,
                'role'  => $this->resource['user']->role,
            ],
            'groups' => collect($groups)->map(function ($group) use ($overrides, $roleId) {
                $group['items'] = collect($group['items'])->map(function ($item) use ($overrides, $roleId) {
                    $item['override'] = $this->resolveOverride($item, $overrides, $roleId);

                    if (!empty($item['sub_items'])) {
                        $item['sub_items'] = collect($item['sub_items'])->map(function ($sub) use ($overrides, $roleId) {
                            $sub['override'] = $this->resolveOverride($sub, $overrides, $roleId);
                            return $sub;
                        })->values()->toArray();
                    }

                    return $item;
                })->values()->toArray();

                return $group;
            })->values()->toArray(),
        ];
    }

    private function resolveOverride(array $item, array $overrides, ?int $roleId): string
    {
        if (isset($overrides[$item['id']]) && in_array($overrides[$item['id']], ['allowed', 'blocked'])) {
            return $overrides[$item['id']];
        }

        $roles = $item['roles'] ?? [];
        if (empty($roles)) {
            return 'allowed';
        }

        if ($roleId === null) {
            return 'blocked';
        }

        $roleIds = collect($roles)->pluck('id')->toArray();
        return in_array($roleId, $roleIds) ? 'allowed' : 'blocked';
    }
}