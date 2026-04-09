<?php

namespace App\Http\Requests\Pengguna;

use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class PenggunaAuthRequest extends FormRequest
{
    use ApiResponse;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
     public function rules(): array
    {
        return [
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi.',
            'password.required'      => 'Password wajib diisi.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $response = $this->validationError('Pastikan email atau nomor HP dan password sudah diisi dengan benar.', $validator->errors());
        throw new HttpResponseException($response);
    }
}
