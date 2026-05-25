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

        $isSuperAdmin = auth()->user()?->role === 'superadmin';

        return [
            // Akun
            'name'          => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'nik'           => [$isStore ? 'required' : 'sometimes', 'string', 'max:50', 'unique:caregiver_profiles,nik,' . $profileId],
            'email'         => [$isStore ? 'required' : 'sometimes', 'email:rfc,dns', 'unique:users,email,' . $userId . ',id'],
            'phone'         => [$isStore ? 'required' : 'sometimes', 'string', 'max:20', 'unique:users,phone,' . $userId . ',id'],
            'password'      => [$isStore ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'birth_place'   => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'birth_date'    => [$isStore ? 'required' : 'sometimes', 'nullable', 'date'],
            'no_str'        => [$isStore ? 'required' : 'sometimes', 'nullable', 'string', 'max:255'],
            'start_working_date' => [$isStore ? 'required' : 'sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'gender'        => [$isStore ? 'required' : 'sometimes', 'in:Laki-laki,Perempuan'],
            'profession'    => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'status'        => ['sometimes'],
            'description'   => ['nullable', 'string'],
            'photo_profile' => [$isStore ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'ktp'           => [$isStore ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:10240'],

            // Bidang Keahlian
            'bidang_keahlian'   => ['nullable', 'array'],
            'bidang_keahlian.*' => ['string', 'max:100'],

            // Region — wajib diisi hanya jika superadmin yang store
            'region_id' => [
                $isStore && $isSuperAdmin ? 'required' : 'nullable',
                'exists:regions,id',
            ],

            // Alamat Rumah
            'home_street_address' => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'home_district'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'home_sub_district'   => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'home_city'           => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'home_province'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'home_postal_code'    => [$isStore ? 'required' : 'sometimes', 'string', 'max:10'],

            // Alamat Kerja
            'work_street_address' => [$isStore ? 'required' : 'sometimes', 'string', 'max:255'],
            'work_district'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'work_sub_district'   => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'work_city'           => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'work_province'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'work_postal_code'    => [$isStore ? 'required' : 'sometimes', 'string', 'max:10'],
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
            'no_str.required'        => 'Nomor STR wajib diisi.',

            'start_working_date.required'        => 'Tanggal mulai bekerja wajib diisi.',
            'start_working_date.date'            => 'Format tanggal mulai bekerja tidak valid.',
            'start_working_date.before_or_equal' => 'Tanggal mulai bekerja tidak boleh lebih dari hari ini.',

            'photo_profile.required' => 'Foto profil harus diunggah.',
            'photo_profile.image'    => 'Foto profil harus berupa gambar JPG atau PNG.',
            'photo_profile.max'      => 'Foto profil maksimal 5MB.',
            'ktp.required'           => 'Foto KTP harus diunggah.',
            'ktp.image'              => 'Foto KTP harus berupa gambar JPG atau PNG.',
            'ktp.max'                => 'Foto KTP maksimal 10MB.',

            'bidang_keahlian.array'    => 'Format bidang keahlian tidak valid.',
            'bidang_keahlian.*.string' => 'Setiap keahlian harus berupa teks.',
            'bidang_keahlian.*.max'    => 'Setiap keahlian maksimal 100 karakter.',

            'region_id.required' => 'Wilayah wajib dipilih.',
            'region_id.exists'   => 'Wilayah yang dipilih tidak valid.',

            'home_street_address.required' => 'Alamat jalan rumah wajib diisi.',
            'home_district.required'       => 'Kecamatan rumah wajib diisi.',
            'home_sub_district.required'   => 'Kelurahan rumah wajib diisi.',
            'home_city.required'           => 'Kota/kabupaten rumah wajib diisi.',
            'home_province.required'       => 'Provinsi rumah wajib diisi.',
            'home_postal_code.required'    => 'Kode pos rumah wajib diisi.',

            'work_street_address.required' => 'Alamat tempat kerja wajib diisi.',
            'work_district.required'       => 'Kecamatan tempat kerja wajib diisi.',
            'work_sub_district.required'   => 'Kelurahan tempat kerja wajib diisi.',
            'work_city.required'           => 'Kota/kabupaten tempat kerja wajib diisi.',
            'work_province.required'       => 'Provinsi tempat kerja wajib diisi.',
            'work_postal_code.required'    => 'Kode pos tempat kerja wajib diisi.',
        ];
    }
}