<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCaregiverServiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'is_active'              => ['required', 'boolean'],
            'custom_price'           => ['nullable', 'numeric', 'min:0'],
            'options'                => ['nullable', 'array'],
            'options.*.id'           => ['required_with:options', 'exists:service_options,id'],
            'options.*.custom_price' => ['required_with:options', 'numeric', 'min:0'],
            'options.*.is_active'    => ['required_with:options', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required'              => 'Status layanan wajib diisi.',
            'custom_price.numeric'            => 'Tarif harus berupa angka.',
            'custom_price.min'                => 'Tarif tidak boleh negatif.',
            'options.*.id.exists'             => 'Opsi tidak ditemukan.',
            'options.*.custom_price.required' => 'Tarif opsi wajib diisi.',
            'options.*.custom_price.numeric'  => 'Tarif opsi harus berupa angka.',
            'options.*.is_active.required'    => 'Status opsi wajib diisi.',
        ];
    }
}