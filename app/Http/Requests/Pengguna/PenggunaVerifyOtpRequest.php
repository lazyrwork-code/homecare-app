<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PenggunaVerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['sometimes', 'required_without:phone', 'email:rfc,dns'],
            'phone' => ['sometimes', 'required_without:email', 'string'],
            'otp'   => ['required', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi',
            'email.email'            => 'Format email tidak valid',
            'phone.required_without' => 'Email atau nomor HP wajib diisi',
            'otp.required'           => 'Kode OTP wajib diisi',
            'otp.digits'             => 'Kode OTP harus terdiri dari 6 digit angka',
        ];
    }
}