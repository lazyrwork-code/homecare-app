<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WilayahResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'code'     => $this->code,
            'bps_code' => $this->bps_code,
            'name'     => $this->name,

            // parent field (muncul sesuai tipe)
            'provinsi_code'  => $this->when(isset($this->provinsi_code),  $this->provinsi_code),
            'kabupaten_code' => $this->when(isset($this->kabupaten_code), $this->kabupaten_code),
            'kecamatan_code' => $this->when(isset($this->kecamatan_code), $this->kecamatan_code),

            'created_at' => $this->created_at?->format('d/m/Y H:i'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}