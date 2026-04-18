<?php

namespace App\Http\Resources\Patient;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientDataResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'nama'            => $this->nama,
            'tanggal_lahir'   => $this->tanggal_lahir,
            'jenis_kelamin'   => $this->jenis_kelamin,
            'hubungan_pasien' => $this->hubungan_pasien,
            'catatan_umum'    => $this->catatan_umum,
            'status'          => $this->status,
            'created_at'      => $this->created_at,
            'updated_at'      => $this->updated_at,
        ];
    }
}