<?php

namespace App\Http\Requests\Caregiver;

use Illuminate\Foundation\Http\FormRequest;

class CaregiverProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'description'  => ['sometimes', 'nullable', 'string'],
            'profession'   => ['sometimes', 'string', 'max:100'],
            'home_address' => ['sometimes', 'string'],
            'work_address' => ['sometimes', 'nullable', 'string'],
        ];
    }
}