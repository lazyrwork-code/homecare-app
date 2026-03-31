<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Models\Region;

class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user       = $this->user;
        $region     = $this->region_id ? Region::find($this->region_id) : null;

        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'username'          => $this->username,
            'email'             => $this->email,
            'role'              => $this->role,
            'status'            => $this->status,
            'profile_photo_url' => $this->profile_photo_path
            ? (str_starts_with($this->profile_photo_path, 'images/')
            ? asset($this->profile_photo_path)
            : asset('storage/' . $this->profile_photo_path))
            : null,
            'created_at'        => $this->created_at?->toDateTimeString(),
            'region_id'         => $this->region_id,
            'region'            => $region ? $region->name : "-"
        ];
    }
}