<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverForgotPasswordRequest extends FormRequest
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
            'email.required' => 'Email atau nomor HP wajib diisi.',
        ];
    }
}