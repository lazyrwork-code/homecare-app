<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverVerifyForgotPasswordOtpRequest extends FormRequest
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
            'email' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'otp'   => ['required', 'string', 'size:6'],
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
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.size'     => 'Kode OTP harus 6 digit.',
        ];
    }
}