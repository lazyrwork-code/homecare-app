<?php

namespace App\Http\Requests\Pengguna;

use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class PenggunaForgotPasswordRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['sometimes', 'string'],
            'phone' => ['sometimes', 'string'],
        ];
    }

    // public function messages(): array
    // {
    //     return [
    //         'email' => 'Email atau nomor HP wajib diisi',
    //         'phone' => 'Email atau nomor HP wajib diisi',
    //     ];
    // }

}