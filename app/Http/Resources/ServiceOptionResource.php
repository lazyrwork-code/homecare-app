<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'service_id'    => $this->service_id,
            'option_name'   => $this->option_name,
            'type'          => $this->type,
            'duration'      => $this->duration,
            'duration_unit' => $this->duration_unit,
            'base_price'    => $this->base_price,
            'price_unit'    => $this->price_unit,
            'description'   => $this->description,
            'is_active'     => $this->is_active,
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}