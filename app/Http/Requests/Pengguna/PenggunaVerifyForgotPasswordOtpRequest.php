<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PenggunaVerifyForgotPasswordOtpRequest extends FormRequest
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
            'email' => ['required_without:phone', 'nullable', 'email'],
            'phone' => ['required_without:email', 'nullable', 'string', 'min:9', 'max:20'],
            'otp'   => ['required', 'string', 'size:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi.',
            'phone.required_without' => 'Email atau nomor HP wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'phone.min'              => 'Nomor HP minimal 9 digit.',
            'phone.max'              => 'Nomor HP maksimal 20 digit.',
            'otp.required'           => 'Kode OTP wajib diisi.',
            'otp.size'               => 'Kode OTP harus terdiri dari 6 karakter.',
        ];
    }
}