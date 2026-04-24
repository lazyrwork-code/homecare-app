<?php

namespace App\Http\Requests\Admin;

use App\Models\CaregiverSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaregiverScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $scheduleId = $this->route('scheduleId');
        $isStore    = is_null($scheduleId);

        return [
            'day'        => [$isStore ? 'required' : 'sometimes', Rule::in(CaregiverSchedule::DAYS)],
            'start_time' => [$isStore ? 'required' : 'sometimes', 'date_format:H:i'],
            'end_time'   => [$isStore ? 'required' : 'sometimes', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'day.required'           => 'Hari wajib dipilih.',
            'day.in'                 => 'Hari tidak valid.',
            'start_time.required'    => 'Waktu mulai wajib diisi.',
            'start_time.date_format' => 'Format waktu mulai tidak valid (HH:MM).',
            'end_time.required'      => 'Waktu selesai wajib diisi.',
            'end_time.date_format'   => 'Format waktu selesai tidak valid (HH:MM).',
            'end_time.after'         => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}