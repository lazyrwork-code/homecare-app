<?php

namespace App\Http\Resources\Rekap;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RekapLayananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this['id'],
            'name'            => $this['name'],
            'type'            => $this['type'],
            'total_caregiver' => $this['total_caregiver'],
            'aktif'           => $this['aktif'],
            'nonaktif'        => $this['nonaktif'],
        ];
    }
}