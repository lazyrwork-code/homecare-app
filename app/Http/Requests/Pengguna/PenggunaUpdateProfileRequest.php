<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PenggunaUpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date'  => ['nullable', 'date'],
            'gender'      => ['nullable', 'in:male,female'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max'      => 'Nama terlalu panjang, maksimal 255 karakter.',
            'gender.in'     => 'Jenis kelamin tidak valid, pilih male atau female.',
        ];
    }
}