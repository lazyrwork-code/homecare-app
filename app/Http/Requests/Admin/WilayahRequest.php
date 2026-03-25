<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class WilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = $this->route('type');
        $id   = $this->route('id');

        $table = match($type) {
            'provinsi'  => 'provinsi',
            'kabupaten' => 'kabupaten',
            'kecamatan' => 'kecamatan',
            'kelurahan' => 'kelurahan',
            default     => 'provinsi',
        };

        $uniqueCode = $id
            ? "required|string|unique:{$table},code,{$id}"
            : "required|string|unique:{$table},code";

        $rules = [
            'code'     => $uniqueCode,
            'bps_code' => 'nullable|string',
            'name'     => 'required|string|max:255',
        ];

        $parentRules = match($type) {
            'kabupaten' => ['provinsi_code'  => 'required|string|exists:provinsi,code'],
            'kecamatan' => ['kabupaten_code' => 'required|string|exists:kabupaten,code'],
            'kelurahan' => ['kecamatan_code' => 'required|string|exists:kecamatan,code'],
            default     => [],
        };

        return array_merge($rules, $parentRules);
    }

    public function messages(): array
    {
        return [
            'code.required'     => 'Kode wilayah wajib diisi.',
            'code.unique'       => 'Kode wilayah sudah terdaftar.',
            'name.required'     => 'Nama wilayah wajib diisi.',
            'provinsi_code.required'  => 'Provinsi wajib dipilih.',
            'provinsi_code.exists'    => 'Provinsi tidak ditemukan.',
            'kabupaten_code.required' => 'Kabupaten wajib dipilih.',
            'kabupaten_code.exists'   => 'Kabupaten tidak ditemukan.',
            'kecamatan_code.required' => 'Kecamatan wajib dipilih.',
            'kecamatan_code.exists'   => 'Kecamatan tidak ditemukan.',
        ];
    }
}