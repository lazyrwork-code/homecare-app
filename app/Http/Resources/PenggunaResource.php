<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PenggunaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'username'          => $this->username,
            'email'             => $this->email,
            'phone'             => $this->phone,
            'role'              => $this->role,
            'status'            => $this->status,
            'birth_place'       => $this->birth_place,
            'birth_date'        => $this->birth_date,
            'gender'            => $this->gender,
            'auth_provider'     => $this->auth_provider,
            'profile_photo_url' => $this->profile_photo_path
                ? (str_starts_with($this->profile_photo_path, 'http://') || str_starts_with($this->profile_photo_path, 'https://')
                    ? $this->profile_photo_path
                    : (str_starts_with($this->profile_photo_path, 'images/')
                        ? asset($this->profile_photo_path)
                        : asset('storage/' . $this->profile_photo_path)))
                : null,
            'created_at'        => $this->created_at?->toDateTimeString(),
        ];
    }
}