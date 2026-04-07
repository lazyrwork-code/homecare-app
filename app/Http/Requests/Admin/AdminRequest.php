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

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        return [
            'name'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'email'      => [
                $isStore ? 'required' : 'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'username'   => [
                $isStore ? 'required' : 'sometimes',
                'string', 'min:3', 'max:50', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($id),
            ],
            'status'     => ['sometimes', 'in:active,inactive'],
            'role'       => [$isStore ? 'required' : 'nullable', 'string'],
            'region_id'  => $isStore ? ['required', 'exists:regions,id'] : ['nullable', 'exists:regions,id'],
            'region_ids' => ['nullable', 'array'],
            'region_ids.*' => ['exists:regions,id'],
            'password'   => [$isStore ? 'required' : 'nullable', 'string'],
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
            'role.required'      => 'Jabatan wajib dipilih.',
            'role.in'            => 'Jabatan tidak valid.',
            'region_id.required' => 'Wilayah wajib dipilih.',
            'region_id.exists'   => 'Wilayah tidak valid.',
            'password.required'  => 'Password wajib diisi.',
            'region_ids.array'      => 'Format wilayah tidak valid.',
            'region_ids.*.exists'   => 'Salah satu wilayah tidak valid.',
            // 'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}