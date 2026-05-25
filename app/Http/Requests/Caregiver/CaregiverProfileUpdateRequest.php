<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Tentang Caregiver
            'description'     => ['sometimes', 'nullable', 'string', 'max:1000'],
            'bidang_keahlian' => ['sometimes', 'nullable', 'array'],
            'bidang_keahlian.*' => ['string', 'max:100'],
            'start_working_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],

            // Alamat Rumah
            'home_province'       => ['sometimes', 'nullable', 'string', 'max:100'],
            'home_city'           => ['sometimes', 'nullable', 'string', 'max:100'],
            'home_district'       => ['sometimes', 'nullable', 'string', 'max:100'],
            'home_sub_district'   => ['sometimes', 'nullable', 'string', 'max:100'],
            'home_postal_code'    => ['sometimes', 'nullable', 'string', 'max:10'],
            'home_street_address' => ['sometimes', 'nullable', 'string', 'max:500'],

            // Alamat Kerja
            'is_same_with_home'   => ['sometimes', 'boolean'],
            'work_province'       => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:100'],
            'work_city'           => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:100'],
            'work_district'       => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:100'],
            'work_sub_district'   => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:100'],
            'work_postal_code'    => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:10'],
            'work_street_address' => ['required_if:is_same_with_home,false', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'bidang_keahlian.array'    => 'Bidang keahlian harus berupa array.',
            'bidang_keahlian.*.string' => 'Setiap bidang keahlian harus berupa teks.',
            'start_working_date.date'            => 'Format tanggal mulai bekerja tidak valid.',
            'start_working_date.before_or_equal' => 'Tanggal mulai bekerja tidak boleh lebih dari hari ini.',
        ];
    }
}