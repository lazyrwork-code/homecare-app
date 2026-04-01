<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverPhotoUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'photo_profile' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo_profile.required' => 'Foto profil wajib diunggah.',
            'photo_profile.image'    => 'File harus berupa gambar.',
            'photo_profile.mimes'    => 'Format foto harus jpg, jpeg, atau png.',
            'photo_profile.max'      => 'Ukuran foto maksimal 2MB.',
        ];
    }
}