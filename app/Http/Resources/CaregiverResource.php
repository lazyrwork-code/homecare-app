<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'id'            => $this->id,
            'user_id'       => $user->id,
            'name'          => $user->name,
            'email'         => $user->email,
            'phone'         => $user->phone,
            'gender'        => $user->gender,
            'birth_place'   => $user->birth_place,
            'birth_date'    => $user->birth_date,
            'nik'           => $this->nik,
            'no_str'        => $this->no_str,
            'profession'    => $this->profession,
            'description'   => $this->description,
            'home_address'  => $this->home_address,
            'work_address'  => $this->work_address,
            'status'        => $this->status,
            'region' => $user->region ? [
                'id'   => $user->region->id,
                'name' => $user->region->name,
            ] : null,
            'photo_profile' => $this->profile_photo_path
                ? asset('storage/' . $this->profile_photo_path)
                : null,
            'ktp'           => $this->ktp_photo_path
                ? asset('storage/' . $this->ktp_photo_path)
                : null,
            'documents'     => CaregiverDocumentResource::collection($this->whenLoaded('documents')),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}