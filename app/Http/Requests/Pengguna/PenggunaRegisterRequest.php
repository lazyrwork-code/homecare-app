<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $identifier = $this->phone ?? $this->email;

        if (!$identifier) return;

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $this->merge(['email' => $identifier, 'phone' => null]);
        } else {
            $normalized = '0' . ltrim($identifier, '0');
            $this->merge(['phone' => $normalized, 'email' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name'                  => ['sometimes', 'string'],
            'email'                 => ['sometimes', 'required_without:phone', 'nullable', 'email:rfc,dns', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone'                 => ['sometimes', 'required_without:email', 'nullable', 'string', 'min:9', 'max:20', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'password'              => [
                'required',
                'string',
                'min:8',
                'max:20',
                'confirmed',
                'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%&*_]).+$/'
            ],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email sudah terdaftar.',
            'phone.required_without' => 'Email atau nomor HP wajib diisi.',
            'phone.unique'           => 'Nomor HP sudah terdaftar.',
            'phone.min'              => 'Nomor HP minimal 9 digit.',
            'phone.max'              => 'Nomor HP maksimal 20 digit.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.max'           => 'Password maksimal 20 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
            'password.regex'         => 'Password harus mengandung minimal 1 huruf kapital, 1 angka, dan 1 karakter khusus (!@#$%&*_).',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ];
    }
}