<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $regions     = $this->relationLoaded('regions') ? $this->regions : collect();
        $regionIds   = $regions->pluck('id')->toArray();
        $regionNames = $regions->pluck('name')->toArray();
        $firstRegion = $regions->first();

        if (!$firstRegion && $this->region_id) {
            $firstRegion = \App\Models\Region::find($this->region_id);
        }

        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'username'            => $this->username,
            'email'               => $this->email,
            'role'                => $this->role,
            'role_id'             => $this->role_id,
            'status'              => $this->status,
            'profile_photo_url' => $this->profile_photo_path
            ? (str_starts_with($this->profile_photo_path, 'http://') || str_starts_with($this->profile_photo_path, 'https://')
                ? $this->profile_photo_path
                : (str_starts_with($this->profile_photo_path, 'images/')
                    ? asset($this->profile_photo_path)
                    : asset('storage/' . $this->profile_photo_path)))
            : null,
            'password_changed_at' => $this->updated_at?->toISOString(),
            'created_at'          => $this->created_at?->toDateTimeString(),

            // Single (admin biasa & backward compat)
            'region_id'           => $firstRegion?->id ?? $this->region_id,
            'region_name'         => $firstRegion?->name ?? '-',
            'region'              => $firstRegion,

            // Multi (superadmin)
            'region_ids'          => $regionIds,
            'region_names'        => $regionNames,
        ];
    }
}