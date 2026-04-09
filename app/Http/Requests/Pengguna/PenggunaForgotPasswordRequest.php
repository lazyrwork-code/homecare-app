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
            'email' => ['sometimes', 'required_without:phone', 'email'],
            'phone' => ['sometimes', 'required_without:email', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi',
            'phone.required_without' => 'Email atau nomor HP wajib diisi',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            $this->validationError('Pastikan email sudah diisi dengan benar.', $validator->errors())
        );
    }
}