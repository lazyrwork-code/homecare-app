<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class ServiceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'option_name'   => 'required|string|max:255',
            'type'          => 'required|in:flat,waktu',
            'duration'      => 'nullable|numeric|min:0',
            'duration_unit' => 'nullable|in:jam,hari|required_if:type,waktu',
            'base_price'    => 'required|numeric|min:0',
            'is_active'     => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'option_name.required'        => 'Nama opsi wajib diisi.',
            'option_name.max'             => 'Nama opsi maksimal 255 karakter.',
            'type.required'               => 'Tipe wajib dipilih.',
            'type.in'                     => 'Tipe harus flat atau waktu.',
            'duration_unit.required_if'   => 'Satuan durasi wajib diisi jika tipe waktu.',
            'duration_unit.in'            => 'Satuan durasi harus jam atau hari.',
            'base_price.required'         => 'Harga dasar wajib diisi.',
            'base_price.min'              => 'Harga dasar tidak boleh negatif.',
        ];
    }
}