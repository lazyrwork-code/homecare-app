<?php

namespace App\Http\Requests\Shift;

use Illuminate\Foundation\Http\FormRequest;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id      = $this->route('id');
        $isStore = is_null($id);

        return [
            'name'       => [$isStore ? 'required' : 'sometimes', 'string', 'max:100'],
            'start_time' => [$isStore ? 'required' : 'sometimes', 'date_format:H:i'],
            'end_time'   => [$isStore ? 'required' : 'sometimes', 'date_format:H:i'],
            'color'      => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active'  => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'Nama shift wajib diisi.',
            'name.max'               => 'Nama shift maksimal 100 karakter.',
            'start_time.required'    => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid. Gunakan format HH:MM.',
            'end_time.required'      => 'Jam selesai wajib diisi.',
            'end_time.date_format'   => 'Format jam selesai tidak valid. Gunakan format HH:MM.',
            'color.regex'            => 'Format warna tidak valid. Gunakan format hex seperti #3B82F6.',
        ];
    }
}