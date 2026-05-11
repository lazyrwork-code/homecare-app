<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_active'                    => ['required', 'boolean'],
            'options'                      => ['required', 'array', 'min:1'],
            'options.*.id'                 => ['required', 'exists:service_options,id'],
            'options.*.custom_price'       => ['required', 'numeric', 'min:0'],
            'options.*.is_active'          => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required'                   => 'Status layanan wajib diisi.',
            'options.required'                     => 'Data opsi paket wajib diisi.',
            'options.*.custom_price.required'      => 'Tarif setiap paket wajib diisi.',
            'options.*.custom_price.numeric'       => 'Tarif paket harus berupa angka.',
            'options.*.is_active.required'         => 'Status setiap paket wajib diisi.',
        ];
    }
}