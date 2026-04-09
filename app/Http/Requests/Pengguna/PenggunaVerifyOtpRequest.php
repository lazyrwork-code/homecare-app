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
            'email'      => ['required', 'string'],
            'otp'        => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'         => 'Email atau nomor HP wajib diisi',
            'otp.required'           => 'Kode OTP wajib diisi',
            'otp.digits'             => 'Kode OTP harus terdiri dari 6 digit angka',
        ];
    }
}