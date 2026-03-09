<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class StorePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'unique:users,email'],
            'username'    => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'phone'       => ['required', 'string', 'min:9', 'max:20'],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date'  => ['nullable', 'date'],
            'gender'      => ['nullable', 'in:male,female'],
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
            'phone.required'     => 'No. Telp wajib diisi.',
            'phone.min'          => 'No. Telp minimal 9 digit.',
            'phone.max'          => 'No. Telp maksimal 20 digit.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'gender.in'          => 'Jenis kelamin tidak valid.',
        ];
    }
}