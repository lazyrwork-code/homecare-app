<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $serviceId = $this->route('service')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('services', 'name')->ignore($serviceId),
            ],
            'type'                 => 'required|in:Layanan Langsung,Layanan Paket',
            'description'          => 'required|string|max:10000', // Bug 8: naikkan limit
            'special_requirements' => 'nullable|string|max:10000', // Bug 8
            'order'                => 'required|integer|min:1',
            'is_active'            => 'boolean',
            'photo'                => 'nullable|image|mimes:jpg,jpeg,png|max:5120',

            'caregivers'   => 'required|array|min:1',
            'caregivers.*' => 'required|string',

            'duration'      => 'required_if:type,Layanan Langsung|nullable|string',
            'duration_unit' => 'required_if:type,Layanan Langsung|nullable|in:Menit,Jam,Hari,Minggu,Bulan,Visit,Shift',
            'base_price'    => 'required_if:type,Layanan Langsung|nullable|numeric|min:0',
            'price_unit'    => 'required_if:type,Layanan Langsung|nullable|in:Per Jam,Per Hari,Per Minggu,Per Bulan,Per Visit,Per Shift',

            'options'                 => 'required_if:type,Layanan Paket|nullable|array|min:1',
            'options.*.option_name'   => 'required|string|max:255',
            'options.*.duration'      => 'required|string',
            'options.*.duration_unit' => 'required|in:Menit,Jam,Hari,Minggu,Bulan,Visit,Shift',
            'options.*.base_price'    => 'required|numeric|min:0',
            'options.*.price_unit'    => 'required|in:Per Jam,Per Hari,Per Minggu,Per Bulan,Per Visit,Per Shift',
            'options.*.description'   => 'nullable|string|max:10000', // Bug 8
            'options.*.is_active'     => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                    => 'Nama layanan wajib diisi.',
            'name.max'                         => 'Nama layanan maksimal 255 karakter.',
            'name.unique'                      => 'Nama layanan sudah digunakan, gunakan nama lain.',
            'type.required'                    => 'Tipe layanan wajib dipilih.',
            'type.in'                          => 'Tipe layanan tidak valid.',
            'description.required'             => 'Deskripsi layanan wajib diisi.',
            'description.max'                  => 'Deskripsi layanan terlalu panjang.',
            'special_requirements.max'         => 'Syarat khusus terlalu panjang.',
            'order.required'                   => 'Urutan tampil wajib diisi.',
            'order.min'                        => 'Urutan tampil minimal 1.',
            'caregivers.required'              => 'Petugas wajib dipilih.',
            'caregivers.min'                   => 'Minimal satu petugas wajib dipilih.',
            'photo.image'                      => 'File harus berupa gambar.',
            'photo.mimes'                      => 'Format gambar harus JPG atau PNG.',
            'photo.max'                        => 'Ukuran gambar maksimal 5MB.',
            'duration.required_if'             => 'Durasi wajib diisi untuk layanan langsung.',
            'duration_unit.required_if'        => 'Satuan durasi wajib dipilih.',
            'duration_unit.in'                 => 'Satuan durasi tidak valid.',
            'base_price.required_if'           => 'Harga dasar wajib diisi.',
            'price_unit.required_if'           => 'Satuan harga wajib dipilih.',
            'price_unit.in'                    => 'Satuan harga tidak valid.',
            'options.required_if'              => 'Minimal satu paket wajib ditambahkan.',
            'options.min'                      => 'Minimal satu paket wajib ditambahkan.',
            'options.*.option_name.required'   => 'Nama paket wajib diisi.',
            'options.*.duration.required'      => 'Durasi paket wajib diisi.',
            'options.*.duration_unit.required' => 'Satuan durasi paket wajib dipilih.',
            'options.*.duration_unit.in'       => 'Satuan durasi paket tidak valid.',
            'options.*.base_price.required'    => 'Harga dasar paket wajib diisi.',
            'options.*.price_unit.required'    => 'Satuan harga paket wajib dipilih.',
            'options.*.price_unit.in'          => 'Satuan harga paket tidak valid.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('base_price')) {
            $this->merge([
                'base_price' => (int) preg_replace('/\D/', '', $this->base_price),
            ]);
        }

        if ($this->has('options')) {
            $options = collect($this->options)->map(function ($opt) {
                $opt['base_price'] = (int) preg_replace('/\D/', '', $opt['base_price'] ?? '');
                return $opt;
            })->toArray();

            $this->merge(['options' => $options]);
        }
    }
}