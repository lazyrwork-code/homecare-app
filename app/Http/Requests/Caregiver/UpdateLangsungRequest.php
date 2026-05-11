<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLangsungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_active'    => ['required', 'boolean'],
            'custom_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required'    => 'Status layanan wajib diisi.',
            'custom_price.required' => 'Tarif wajib diisi.',
            'custom_price.numeric'  => 'Tarif harus berupa angka.',
            'custom_price.min'      => 'Tarif tidak boleh kurang dari 0.',
        ];
    }
}