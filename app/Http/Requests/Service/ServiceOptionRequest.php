<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class ServiceOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'option_name'   => 'required|string|max:255',
            'type'          => 'required|in:Layanan Langsung,Layanan Paket',
            'duration'      => 'required|string',
            'duration_unit' => 'required|in:Menit,Jam,Hari,Minggu,Bulan,Visit,Shift',
            'base_price'    => 'required|numeric|min:0',
            'price_unit'    => 'required|in:Per Jam,Per Hari,Per Minggu,Per Bulan,Per Visit,Per Shift',
            'description'   => 'nullable|string',
            'is_active'     => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'option_name.required'   => 'Nama opsi wajib diisi.',
            'option_name.max'        => 'Nama opsi maksimal 255 karakter.',
            'type.required'          => 'Tipe wajib dipilih.',
            'type.in'                => 'Tipe harus Layanan Langsung atau Layanan Paket.',
            'duration.required'      => 'Durasi wajib diisi.',
            'duration_unit.required' => 'Satuan durasi wajib dipilih.',
            'duration_unit.in'       => 'Satuan durasi tidak valid.',
            'base_price.required'    => 'Harga dasar wajib diisi.',
            'base_price.min'         => 'Harga dasar tidak boleh negatif.',
            'price_unit.required'    => 'Satuan harga wajib dipilih.',
            'price_unit.in'          => 'Satuan harga tidak valid.',
        ];
    }
}