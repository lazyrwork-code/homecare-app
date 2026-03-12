<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => 'required|string|max:255',
            'path'       => 'nullable|string|max:255',
            'icon'       => 'nullable|string|max:255',
            'parent_id'  => 'nullable|exists:menu_items,id',
            'order'      => 'required|integer|min:0',
            'is_new'     => 'boolean',
            'is_pro'     => 'boolean',
            'is_active'  => 'boolean',
            'role_ids'   => 'nullable|array',
            'role_ids.*' => 'exists:role,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Nama item wajib diisi.',
            'order.required'    => 'Order wajib diisi.',
            'order.integer'     => 'Order harus berupa angka.',
            'order.min'         => 'Order tidak boleh kurang dari 0.',
            'parent_id.exists'  => 'Parent item tidak ditemukan.',
            'role_ids.*.exists' => 'Role tidak ditemukan.',
        ];
    }
}