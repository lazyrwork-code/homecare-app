<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCaregiverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['sometimes', 'string', 'max:255'],
            'nik'           => ['sometimes', 'string', 'max:50'],
            'birth_place'   => ['sometimes', 'nullable', 'string', 'max:255'],
            'birth_date'    => ['sometimes', 'nullable', 'date'],
            'gender'        => ['sometimes', 'nullable', 'in:male,female'],
            'description'   => ['sometimes', 'nullable', 'string'],
            'home_address'  => ['sometimes', 'nullable', 'string'],
            'work_address'  => ['sometimes', 'nullable', 'string'],
            'profession'    => ['sometimes', 'nullable', 'string', 'max:100'],
            'status'        => ['sometimes', 'nullable', 'in:active,inactive'],
            'password'      => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'photo_profile' => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'ktp'           => ['sometimes', 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],
            'document'      => ['sometimes', 'nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.max'          => 'Nama terlalu panjang. Maksimal 255 karakter.',
            'gender.in'         => 'Jenis kelamin tidak valid. Pilih male atau female.',
            'status.in'         => 'Status tidak valid. Pilih active atau inactive.',
            'password.min'      => 'Password minimal 8 karakter.',
            'password.confirmed'=> 'Konfirmasi password tidak cocok.',
            'photo_profile.image' => 'Foto profil harus berupa gambar.',
            'photo_profile.max'   => 'Foto profil maksimal 5MB.',
            'ktp.max'             => 'Foto KTP maksimal 10MB.',
            'document.max'        => 'Dokumen maksimal 10MB.',
        ];
    }
}