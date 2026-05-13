<?php

namespace App\Http\Resources\Rekap;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RekapCaregiverDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id'            => $this['id'],
            'name'          => $this['name'],
            'type'          => $this['type'],
            'duration'      => $this['duration'],
            'duration_unit' => $this['duration_unit'],
            'is_active'     => $this['is_active'],
        ];

        if ($this['type'] === 'Layanan Langsung') {
            $data['base_price']   = $this['base_price'];
            $data['price_unit']   = $this['price_unit'];
            $data['custom_price'] = $this['custom_price'];
        }

        if ($this['type'] === 'Layanan Paket') {
            $data['options']              = $this['options'];
            $data['total_paket']          = $this['total_paket'];
            $data['total_paket_aktif']    = $this['total_paket_aktif'];
            $data['total_paket_nonaktif'] = $this['total_paket_nonaktif'];
        }

        return $data;
    }
}