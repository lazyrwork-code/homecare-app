<?php

namespace App\Http\Resources\Rekap;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RekapCaregiverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this['id'],
            'name'          => $this['name'],
            'profession'    => $this['profession'],
            'total_layanan' => $this['total_layanan'],
            'aktif'         => $this['aktif'],
            'nonaktif'      => $this['nonaktif'],
        ];
    }
}