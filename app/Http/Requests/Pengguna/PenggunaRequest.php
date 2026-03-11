<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->phone) {
            $stripped = ltrim($this->phone, '0');
            $this->merge([
                'phone' => $stripped ? '0' . $stripped : $this->phone,
            ]);
        }
    }

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        return [
            'name'        => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'email'       => [$isStore ? 'required' : 'sometimes', 'email', Rule::unique('users', 'email')->ignore($id)],
            'phone'       => [$isStore ? 'required' : 'sometimes', 'string', 'min:9', 'max:20', Rule::unique('users', 'phone')->ignore($id)],
            'password'    => [$isStore ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date'  => ['nullable', 'date'],
            'photo'       => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'gender'      => ['nullable', Rule::in(['male', 'female'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama wajib diisi.',
            'name.max'           => 'Nama terlalu panjang. Maksimal 255 karakter.',
            'email.required'     => 'Email wajib diisi.',
            'email.unique'       => 'Email sudah digunakan.',
            'phone.required'     => 'No. Telp wajib diisi.',
            'phone.unique'       => 'No. Telp sudah digunakan.',
            'phone.min'          => 'No. Telp minimal 9 digit.',
            'phone.max'          => 'No. Telp maksimal 20 digit.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'gender.in'          => 'Jenis kelamin tidak valid. Pilih male atau female.',
        ];
    }
}