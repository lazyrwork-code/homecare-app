<?php

namespace App\Http\Resources\Rekap;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RekapLayananEditResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'type'                 => $this->type,
            'duration'             => $this->duration,
            'duration_unit'        => $this->duration_unit,
            'price_unit'           => $this->price_unit,
            'is_active'            => $this->is_active,
            'caregiver_name'       => $this->caregiver_name,
            'caregiver_profession' => $this->caregiver_profession,
            'updated_at'           => $this->updated_at,
        ];

        if ($this->type === 'Layanan Langsung') {
            $data['standard_price'] = $this->standard_price;
            $data['custom_price']   = $this->custom_price;
        }

        if ($this->type === 'Layanan Paket') {
            $data['options']           = $this->options;
            $data['total_paket']       = $this->total_paket;
            $data['total_paket_aktif'] = $this->total_paket_aktif;
        }

        return $data;
    }
}