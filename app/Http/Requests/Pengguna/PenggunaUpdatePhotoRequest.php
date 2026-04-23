<?php

namespace App\Http\Requests\Pengguna;

use Illuminate\Foundation\Http\FormRequest;

class PenggunaUpdatePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->input('photo') && !$this->hasFile('photo')) {
            return [
                'photo' => ['required', 'string'],
            ];
        }

        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,heic,heif', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Foto wajib diupload.',
            'photo.image'    => 'File harus berupa gambar.',
            'photo.mimes'    => 'Format foto harus jpg, jpeg, png, heic, atau heif.',
            'photo.max'      => 'Ukuran foto maksimal 10MB.',
            'photo.string'   => 'Format foto tidak valid.',
        ];
    }
}