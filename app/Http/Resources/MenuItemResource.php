<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MenuItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'menu_group_id' => $this->menu_group_id,
            'parent_id'     => $this->parent_id,
            'name'          => $this->name,
            'path'          => $this->path,
            'icon'          => $this->icon,
            'is_new'        => $this->is_new,
            'is_pro'        => $this->is_pro,
            'is_active'     => $this->is_active,
            'order'         => $this->order,
            'roles'         => $this->whenLoaded('roles', fn() => $this->roles->map(fn($r) => [
                'id'   => $r->id,
                'name' => $r->name,
            ])),
            'sub_items'     => MenuItemResource::collection($this->whenLoaded('subItems')),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}