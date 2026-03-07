<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $adminId = $this->route('id'); // ambil {id} dari route

        return [
            'name'        => ['sometimes', 'string', 'max:255'],
            'username'    => ['sometimes', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username,' . $adminId],
            'email'       => ['sometimes', 'email', 'unique:users,email,' . $adminId],
            'phone'       => ['sometimes', 'nullable', 'string', 'max:20'],
            'birth_place' => ['sometimes', 'nullable', 'string', 'max:255'],
            'birth_date'  => ['sometimes', 'nullable', 'date'],
            'gender'      => ['sometimes', 'nullable', 'in:male,female'],
            'password'    => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.max'       => 'Nama terlalu panjang. Maksimal 255 karakter.',
            'phone.max'      => 'Nomor telepon terlalu panjang. Maksimal 20 karakter.',
            'gender.in'      => 'Jenis kelamin tidak valid. Pilih male atau female.',
            'password.min'   => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}