<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class MenuGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'     => 'required|string|max:255',
            'order'     => 'required|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Nama group wajib diisi.',
            'order.required' => 'Order wajib diisi.',
            'order.integer'  => 'Order harus berupa angka.',
            'order.min'      => 'Order tidak boleh kurang dari 0.',
        ];
    }
}