<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->phone) {
            $stripped = ltrim($this->phone, '0');
            $this->merge([
                'phone' => $stripped ? '0' . $stripped : $this->phone,
            ]);
        }
    }

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        return [
            'name'        => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'email'       => [
                $isStore ? 'required' : 'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'username'    => [
                $isStore ? 'required' : 'sometimes',
                'string', 'min:3', 'max:50', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'region_id'   => [$isStore ? 'required' : 'sometimes', 'exists:regions,id'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'password'    => [$isStore ? 'required' : 'nullable', 'string', 'confirmed'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date'  => ['nullable', 'date'],
            'gender'      => ['nullable', Rule::in(['male', 'female'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama wajib diisi.',
            'name.max'           => 'Nama terlalu panjang. Maksimal 255 karakter.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email sudah digunakan.',
            'username.required'  => 'Username wajib diisi.',
            'username.unique'    => 'Username sudah digunakan.',
            'username.min'       => 'Username minimal 3 karakter.',
            'username.max'       => 'Username maksimal 50 karakter.',
            'region_id.required' => 'Wilayah wajib dipilih.',
            'region_id.exists'   => 'Wilayah tidak valid.',
            'phone.max'          => 'No. Telp maksimal 20 digit.',
            'phone.unique'       => 'No. Telp sudah digunakan.',
            'password.required'  => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'gender.in'          => 'Jenis kelamin tidak valid. Pilih male atau female.',
        ];
    }
}