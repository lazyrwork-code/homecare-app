<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLayananOptionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'custom_price' => ['required', 'numeric', 'min:0'],
            'is_active'    => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'custom_price.required' => 'Tarif wajib diisi.',
            'custom_price.numeric'  => 'Tarif harus berupa angka.',
            'custom_price.min'      => 'Tarif tidak boleh negatif.',
            'is_active.required'    => 'Status wajib diisi.',
        ];
    }
}