<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverPhotoUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->input('photo_profile') && !$this->hasFile('photo_profile')) {
            return [
                'photo_profile' => ['required', 'string'],
            ];
        }

        return [
            'photo_profile' => ['required', 'image', 'mimes:jpg,jpeg,png,heic,heif', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo_profile.required' => 'Foto profil wajib diunggah.',
            'photo_profile.image'    => 'File harus berupa gambar.',
            'photo_profile.mimes'    => 'Format foto harus jpg, jpeg, png, heic, atau heif.',
            'photo_profile.max'      => 'Ukuran foto maksimal 10MB.',
            'photo_profile.string'   => 'Format foto tidak valid.',
        ];
    }
}