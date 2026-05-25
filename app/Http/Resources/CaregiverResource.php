<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user        = $this->user;
        $homeAddress = $this->relationLoaded('homeAddress') ? $this->homeAddress : null;
        $workAddress = $this->relationLoaded('workAddress') ? $this->workAddress : null;
        $region      = $user?->region;

        return [
            'id'              => $this->id,
            'user_id'         => $user?->id,
            'name'            => $user?->name,
            'email'           => $user?->email,
            'phone'           => $user?->phone,
            'gender'          => $user?->gender,
            'birth_place'     => $user?->birth_place,
            'birth_date'      => $user?->birth_date
                ? Carbon::parse($user->birth_date)->locale('id')->isoFormat('D MMMM YYYY')
                : null,
            'nik'             => $this->nik,
            'no_str'          => $this->no_str,
            'start_working_date' => $this->start_working_date
                ? Carbon::parse($this->start_working_date)->locale('id')->isoFormat('D MMMM YYYY')
                : null,
            'profession'      => $this->profession,
            'description'     => $this->description,
            'status'          => $this->status,
            'bidang_keahlian' => $this->bidang_keahlian,
            'region'          => [
                'id'   => $user?->region_id,
                'name' => $region?->name ?? '-',
            ],
            'photo_profile' => $this->profile_photo_path
                ? asset('storage/' . $this->profile_photo_path)
                : null,
            'ktp' => $this->ktp_photo_path
                ? asset('storage/' . $this->ktp_photo_path)
                : null,
            'home_address' => $homeAddress ? [
                'id'             => $homeAddress->id,
                'street_address' => $homeAddress->street_address,
                'district'       => $homeAddress->district,
                'sub_district'   => $homeAddress->sub_district,
                'city'           => $homeAddress->city,
                'province'       => $homeAddress->province,
                'postal_code'    => $homeAddress->postal_code,
                'country'        => $homeAddress->country,
            ] : null,
            'work_address' => $workAddress ? [
                'id'             => $workAddress->id,
                'street_address' => $workAddress->street_address,
                'district'       => $workAddress->district,
                'sub_district'   => $workAddress->sub_district,
                'city'           => $workAddress->city,
                'province'       => $workAddress->province,
                'postal_code'    => $workAddress->postal_code,
                'country'        => $workAddress->country,
            ] : null,
            'documents'  => CaregiverDocumentResource::collection($this->whenLoaded('documents')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}