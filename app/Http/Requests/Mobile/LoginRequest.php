<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => ['sometimes', 'required_without:phone', 'email:rfc,dns'],
            'phone'    => ['sometimes', 'required_without:email', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi.',
            'phone.required_without' => 'Email atau nomor HP wajib diisi.',
            'password.required'      => 'Password wajib diisi.',
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Pastikan email atau nomor HP dan password sudah diisi.',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}