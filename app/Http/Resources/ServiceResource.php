<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'type'                 => $this->type,
            'description'          => $this->description,
            'special_requirements' => $this->special_requirements,
            'order'                => $this->order,
            'is_active'            => $this->is_active,
            'photo'                => $this->photo
                ? asset('storage/' . $this->photo)
                : null,

            // Layanan Langsung
            'duration'             => $this->duration,
            'duration_unit'        => $this->duration_unit,
            'base_price'           => $this->base_price,
            'price_unit'           => $this->price_unit,

            // Petugas — array of profession
            'caregivers' => $this->whenLoaded('caregivers',
                fn() => $this->caregivers
                    ->map(fn($c) => $c->caregiverProfile?->profession)
                    ->filter()
                    ->unique()
                    ->values()
            ),

            // Layanan Paket — via service_options
            'options' => $this->whenLoaded('serviceOptions',
                fn() => $this->serviceOptions->map(fn($o) => [
                    'id'            => $o->id,
                    'option_name'   => $o->option_name,
                    'type'          => $o->type,
                    'duration'      => $o->duration,
                    'duration_unit' => $o->duration_unit,
                    'base_price'    => $o->base_price,
                    'price_unit'    => $o->price_unit,
                    'description'   => $o->description,
                    'is_active'     => $o->is_active,
                ])->values()
            ),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}