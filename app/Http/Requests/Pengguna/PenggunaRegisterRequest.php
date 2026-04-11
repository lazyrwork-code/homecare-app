<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaRegisterRequest extends FormRequest
{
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
            'name'     => ['nullable', 'string', 'max:255'],
            'email'    => ['sometimes', 'required_without:phone', 'email:rfc,dns', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone'    => ['sometimes', 'required_without:email', 'string', 'max:20', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'confirmed',
                'regex:/^(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%&*_]).+$/'
            ],
            'password_confirmation' => [
                'required',
                'string'
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Email atau nomor HP wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'phone.required_without' => 'Email atau nomor HP wajib diisi',
            'phone.unique' => 'Nomor handphone sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
            'name.max' => 'Nama yang kamu masukkan terlalu panjang. Maksimal 255 karakter.',
        ];
    }
}
