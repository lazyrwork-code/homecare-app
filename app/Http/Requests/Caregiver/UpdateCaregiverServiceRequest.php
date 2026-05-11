<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCaregiverServiceRequest extends FormRequest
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
            // Untuk Layanan Paket
            'options'               => ['sometimes', 'array'],
            'options.*.id'          => ['required_with:options', 'exists:service_options,id'],
            'options.*.custom_price'=> ['required_with:options', 'numeric', 'min:0'],
            'options.*.is_active'   => ['required_with:options', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_active.required'          => 'Status layanan wajib diisi.',
            'custom_price.required'       => 'Tarif saya wajib diisi.',
            'custom_price.numeric'        => 'Tarif harus berupa angka.',
            'custom_price.min'            => 'Tarif tidak boleh kurang dari 0.',
            'options.*.custom_price.required_with' => 'Tarif setiap paket wajib diisi.',
            'options.*.custom_price.numeric'       => 'Tarif paket harus berupa angka.',
            'options.*.is_active.required_with'    => 'Status setiap paket wajib diisi.',
        ];
    }
}