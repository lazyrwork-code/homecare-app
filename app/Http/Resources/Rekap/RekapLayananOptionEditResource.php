<?php

namespace App\Http\Resources\Rekap;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RekapLayananOptionEditResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'type'                 => $this->type,
            'duration'             => $this->duration,
            'duration_unit'        => $this->duration_unit,
            'standard_price'       => $this->standard_price,
            'price_unit'           => $this->price_unit,
            'custom_price'         => $this->custom_price,
            'is_active'            => $this->is_active,
            'caregiver_name'       => $this->caregiver_name,
            'caregiver_profession' => $this->caregiver_profession,
            'updated_at'           => $this->updated_at,
        ];
    }
}