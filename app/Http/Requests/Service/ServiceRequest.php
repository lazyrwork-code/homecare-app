<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'type'        => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'price'       => 'nullable|numeric|min:0',
            'order'       => 'nullable|integer|min:0',
            'is_active'   => 'boolean',
            'photo'       => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama layanan wajib diisi.',
            'name.max'      => 'Nama layanan maksimal 255 karakter.',
            'photo.image'   => 'File harus berupa gambar.',
            'photo.mimes'   => 'Format gambar harus JPG atau PNG.',
            'photo.max'     => 'Ukuran gambar maksimal 2MB.',
        ];
    }
}