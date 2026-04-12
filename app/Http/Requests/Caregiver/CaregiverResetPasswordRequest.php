<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $identifier = $this->email ?? $this->phone ?? null;

        if ($identifier && !filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $this->merge([
                'phone' => '0' . ltrim($identifier, '0'),
                'email' => null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'email'                 => ['nullable', 'string'],
            'phone'                 => ['nullable', 'string'],
            'token'                 => ['required', 'string'],
            'password'              => ['required', 'string', 'min:8', 'max:20', 'confirmed', 'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%&*_]).+$/'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (empty($this->email) && empty($this->phone)) {
                $validator->errors()->add('email', 'Email atau nomor HP wajib diisi.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'token.required'                 => 'Token wajib diisi.',
            'password.required'              => 'Password wajib diisi.',
            'password.min'                   => 'Password minimal 8 karakter.',
            'password.max'                   => 'Password maksimal 20 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak cocok.',
            'password.regex'                 => 'Password harus mengandung minimal 1 huruf kapital, 1 angka, dan 1 karakter khusus (!@#$%&*_).',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ];
    }
}