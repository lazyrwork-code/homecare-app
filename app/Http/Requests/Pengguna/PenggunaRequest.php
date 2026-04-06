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
            'name'          => [$isStore ? 'required' : 'sometimes', 'string', 'min:3', 'max:60'],
            'email'         => [$isStore ? 'required' : 'sometimes', 'email', Rule::unique('users', 'email')->ignore($id)],
            'phone'         => [$isStore ? 'required' : 'sometimes', 'string', 'min:9', 'max:20', Rule::unique('users', 'phone')->ignore($id)],
            'gender'        => ['nullable', 'in:male,female'],
            'birth_place'   => ['nullable', 'string', 'max:100'],
            'birth_date'    => ['nullable', 'date', 'before_or_equal:' . now()->subYears(17)->toDateString()],
            'status'        => ['nullable', 'in:active,inactive'],
            'password'      => [$isStore ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'photo_profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'photo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'Nama wajib diisi.',
            'name.min'               => 'Nama minimal 3 karakter.',
            'name.max'               => 'Nama maksimal 60 karakter.',
            'email.required'         => 'Email wajib diisi.',
            'email.unique'           => 'Email sudah digunakan.',
            'phone.required'         => 'No. Telp wajib diisi.',
            'phone.unique'           => 'No. Telp sudah digunakan.',
            'phone.min'              => 'No. Telp minimal 9 digit.',
            'phone.max'              => 'No. Telp maksimal 20 digit.',
            'gender.in'              => 'Jenis kelamin tidak valid.',
            'birth_date.before_or_equal' => 'Pengguna harus berusia minimal 17 tahun.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
            'photo_profile.image'    => 'File harus berupa gambar.',
            'photo_profile.mimes'    => 'Foto harus berformat JPG atau PNG.',
            'photo_profile.max'      => 'Ukuran foto maksimal 2MB.',
        ];
    }
}