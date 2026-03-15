<?php

namespace App\Http\Requests\Region;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        return [
            'name'         => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'kabupaten_id' => [$isStore ? 'required' : 'sometimes', 'exists:kabupaten,id'],
            'description'  => ['nullable', 'string'],
            'is_active'    => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'Nama wilayah wajib diisi.',
            'name.max'              => 'Nama terlalu panjang. Maksimal 255 karakter.',
            'kabupaten_id.required' => 'Kabupaten wajib dipilih.',
            'kabupaten_id.exists'   => 'Kabupaten tidak valid.',
        ];
    }
}