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
            'phone'      => ['required_without:email', 'string'],
            'email'      => ['required_without:phone', 'email'],
            'otp'        => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required'         => 'Nomor telepon tidak teridentifikasi, hubungi administrator anda',
            'otp.required'           => 'Kode OTP wajib diisi',
            'otp.digits'             => 'Kode OTP harus terdiri dari 6 digit angka',
        ];
    }
}