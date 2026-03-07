<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user    = $this->user;
        $profile = $this->resource; // $this adalah CaregiverProfile

        return [
            'id'                => $profile->id,
            'user_id'           => $user->id,
            'name'              => $user->name,
            'email'             => $user->email,
            'nik'               => $profile->nik,
            'birth_place'       => $user->birth_place,
            'birth_date'        => $user->birth_date,
            'gender'            => $user->gender,
            'description'       => $profile->description,
            'home_address'      => $profile->home_address,
            'work_address'      => $profile->work_address,
            'profession'        => $profile->profession,
            'status'            => $profile->status,
            'profile_photo_url' => $profile->profile_photo_path
                ? asset('storage/' . $profile->profile_photo_path)
                : null,
            'ktp_photo_url'     => $profile->ktp_photo_path
                ? asset('storage/' . $profile->ktp_photo_path)
                : null,
            'document_url'      => $profile->document_path
                ? asset('storage/' . $profile->document_path)
                : null,
            'created_at'        => $profile->created_at?->toDateTimeString(),
        ];
    }
}