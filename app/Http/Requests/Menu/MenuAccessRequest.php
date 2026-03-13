<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

class MenuAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'menu_item_id' => 'required|exists:menu_items,id',
            'is_allowed'   => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'menu_item_id.required' => 'Menu item wajib dipilih.',
            'menu_item_id.exists'   => 'Menu item tidak ditemukan.',
            'is_allowed.boolean'    => 'Nilai is_allowed harus boolean.',
        ];
    }
}