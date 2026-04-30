<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'type'        => $this->type,           // tambah
            'description' => $this->description,
            'price'       => $this->price,
            'order'       => $this->order,          // tambah
            'is_active'   => $this->is_active,
            'photo'       => $this->photo
                ? asset('storage/' . $this->photo)
                : null,
            // Petugas: ambil nama caregiver dari relasi
            'caregivers'  => $this->whenLoaded('caregivers', fn() =>
                $this->caregivers->map(fn($c) => $c->name)->join(', ')
            ),
            'created_at'  => $this->created_at?->toDateTimeString(),
            'updated_at'  => $this->updated_at?->toDateTimeString(),
            // is_status_active → dihapus
        ];
    }
}