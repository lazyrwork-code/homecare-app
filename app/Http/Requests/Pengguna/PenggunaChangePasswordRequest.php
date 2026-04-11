<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PenggunaChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isGoogle = $this->user()->auth_provider === 'google';

        return [
            'current_password'      => $isGoogle ? ['nullable'] : ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'max:20', 'confirmed', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%&*_]).+$/'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Sandi lama wajib diisi.',
            'password.required'         => 'Sandi baru wajib diisi.',
            'password.min'              => 'Sandi baru minimal 8 karakter.',
            'password.max'              => 'Sandi baru maksimal 20 karakter.',
            'password.confirmed'        => 'Konfirmasi sandi tidak cocok.',
            'password.regex'            => 'Sandi baru harus mengandung minimal 1 huruf kapital, 1 angka, dan 1 karakter khusus (!@#$%&*_).',
            'password_confirmation.required' => 'Konfirmasi sandi wajib diisi.',
        ];
    }
}