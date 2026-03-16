<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'username'          => $this->username,
            'email'             => $this->email,
            'role'              => $this->role,
            'status'            => $this->status,
            'region_id'         => $this->region_id,
            'profile_photo_url' => $this->profile_photo_path
                ? (str_starts_with($this->profile_photo_path, 'images/')
                    ? asset($this->profile_photo_path)
                    : asset('storage/' . $this->profile_photo_path))
                : null,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}