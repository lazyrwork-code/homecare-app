<?php

namespace App\Http\Requests\Shift;

use App\Models\UserShift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserShiftRequest extends FormRequest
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
            'user_id'  => [
                $isStore ? 'required' : 'sometimes',
                'integer',
                'exists:users,id',
            ],
            'shift_id' => [
                $isStore ? 'required' : 'sometimes',
                'integer',
                'exists:shifts,id',
            ],
            'date'     => [
                $isStore ? 'required' : 'sometimes',
                'date',
                'date_format:Y-m-d',
                // pastikan user belum punya shift di tanggal ini
                $isStore ? Rule::unique('user_shifts', 'date')->where(
                    fn($query) => $query->where('user_id', $this->user_id)
                ) : Rule::unique('user_shifts', 'date')->where(
                    fn($query) => $query->where('user_id', $this->user_id)
                )->ignore($id),
            ],
            'status'   => [
                'sometimes',
                Rule::in(array_keys(UserShift::STATUSES)),
            ],
            'note'     => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required'  => 'User wajib dipilih.',
            'user_id.exists'    => 'User tidak ditemukan.',
            'shift_id.required' => 'Shift wajib dipilih.',
            'shift_id.exists'   => 'Shift tidak ditemukan.',
            'date.required'     => 'Tanggal wajib diisi.',
            'date.date_format'  => 'Format tanggal tidak valid. Gunakan format YYYY-MM-DD.',
            'date.unique'       => 'User ini sudah memiliki shift di tanggal tersebut.',
            'status.in'         => 'Status tidak valid.',
            'note.max'          => 'Catatan maksimal 500 karakter.',
        ];
    }
}