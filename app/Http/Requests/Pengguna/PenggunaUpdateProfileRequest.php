<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaUpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->phone) {
            $this->merge([
                'phone' => '0' . ltrim($this->phone, '0'),
            ]);
        }
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name'        => ['sometimes', 'string', 'min:3', 'max:60'],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:100'],
            'birth_date'  => ['sometimes', 'nullable', 'date', 'before_or_equal:' . now()->subYears(17)->toDateString()],
            'gender'      => ['sometimes', 'nullable', 'in:Laki-laki,Perempuan'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min'                   => 'Nama minimal 3 karakter.',
            'name.max'                   => 'Nama maksimal 60 karakter.',
            'gender.in'                  => 'Jenis kelamin tidak valid, pilih Laki-laki atau Perempuan.',
            'birth_date.before_or_equal' => 'Pengguna harus berusia minimal 17 tahun.',
        ];
    }
}