<?php

namespace App\Http\Requests\Patient;

use App\Models\PatientData;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PatientDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

   public function rules(): array
    {
        $isUpdate      = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $userId        = $this->attributes->get('user_id')  // dari user biasa (middleware)
                            ?? $this->route('userId')        // dari admin store (route param)
                            ?? $this->route('patientData')?->user_id; // dari admin update (model binding)
        $patientDataId = $this->route('patientData')?->id;

        return [
            'nama' => [
                $isUpdate ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('patient_data')->where(fn($q) =>
                    $q->where('user_id', $userId)
                    ->whereRaw('LOWER(nama) = ?', [strtolower($this->nama ?? '')])
                )->ignore($patientDataId),
            ],
            'tanggal_lahir'   => [$isUpdate ? 'sometimes' : 'required', 'date_format:Y-m-d'],
            'jenis_kelamin'   => [$isUpdate ? 'sometimes' : 'required', 'in:Laki-laki,Perempuan'],
            'hubungan_pasien' => [$isUpdate ? 'sometimes' : 'required', 'string', Rule::in(PatientData::HUBUNGAN_LIST)],
            'catatan_umum'    => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'             => 'Nama pasien harus diisi.',
            'nama.max'                  => 'Nama pasien terlalu panjang. Maksimal 255 karakter.',
            'nama.unique'               => 'Nama pasien sudah terdaftar pada akun Anda.',
            'tanggal_lahir.required'    => 'Tanggal lahir harus diisi.',
            'tanggal_lahir.date_format' => 'Format tanggal lahir tidak valid. Gunakan format YYYY-MM-DD.',
            'jenis_kelamin.required'    => 'Jenis kelamin harus dipilih.',
            'jenis_kelamin.in'          => 'Jenis kelamin harus Laki-laki atau Perempuan.',
            'hubungan_pasien.required'  => 'Hubungan pasien harus diisi.',
            'hubungan_pasien.in'        => 'Hubungan pasien tidak valid.',
            'catatan_umum.max'          => 'Catatan umum terlalu panjang. Maksimal 1000 karakter.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator, response()->json([
            'success' => false,
            'message' => 'Pastikan untuk mengisi form dengan benar',
            'errors'  => $validator->errors(),
        ], 422));
    }
}