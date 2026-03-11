<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->phone) {
            $this->merge([
                'phone' => '0' . ltrim($this->phone, '0'),
            ]);
        }
    }

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        $userId    = $isStore ? null : $id;
        $profileId = $isStore ? null : \App\Models\CaregiverProfile::where('user_id', $id)->value('id');

        return [
            'name'          => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'nik'           => [$isStore ? 'required' : 'sometimes', 'string', 'max:50', 'unique:caregiver_profiles,nik,' . $profileId],
            'email'         => [$isStore ? 'required' : 'sometimes', 'email:rfc,dns', 'unique:users,email,' . $userId . ',id'],
            'phone'         => [$isStore ? 'required' : 'sometimes', 'string', 'max:20', 'unique:users,phone,' . $userId . ',id'],
            'password'      => [$isStore ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'birth_place'   => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'birth_date'    => [$isStore ? 'required' : 'sometimes', 'date'],
            'gender'        => [$isStore ? 'required' : 'sometimes', 'in:male,female'],
            'profession'    => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'home_address'  => [$isStore ? 'required' : 'sometimes', 'string'],
            'work_address'  => [$isStore ? 'required' : 'sometimes', 'string'],
            'status'        => ['sometimes', 'in:active,inactive'],
            'description'   => ['nullable', 'string'],
            'photo_profile' => [$isStore ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'ktp'           => [$isStore ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'document'      => [$isStore ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.unique'             => 'NIK sudah terdaftar, gunakan NIK lain.',
            'email.unique'           => 'Email sudah terdaftar, gunakan email lain.',
            'phone.unique'           => 'Nomor telepon sudah terdaftar, gunakan nomor lain.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Password tidak cocok dengan konfirmasi.',
            'photo_profile.required' => 'Foto profil harus diunggah.',
            'photo_profile.image'    => 'Foto profil harus berupa gambar JPG atau PNG.',
            'photo_profile.max'      => 'Foto profil maksimal 5MB.',
            'ktp.required'           => 'Foto KTP harus diunggah.',
            'ktp.image'              => 'Foto KTP harus berupa gambar JPG atau PNG.',
            'ktp.max'                => 'Foto KTP maksimal 10MB.',
            'document.required'      => 'Dokumen harus diunggah.',
            'document.mimes'         => 'Dokumen harus berupa PDF, DOC, DOCX, JPG, atau PNG.',
            'document.max'           => 'Dokumen maksimal 10MB.',
        ];
    }
}