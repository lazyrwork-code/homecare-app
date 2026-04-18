<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientData extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nama',
        'tanggal_lahir',
        'jenis_kelamin',
        'status',
        'hubungan_pasien',
        'catatan_umum',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    const STATUS_AKTIF    = 'active';
    const STATUS_NONAKTIF = 'inactive';

    const HUBUNGAN_LIST = [
        'Diri Sendiri',
        'Ayah',
        'Ibu',
        'Anak',
        'Saudara Kandung',
        'Kakek',
        'Nenek',
        'Cucu',
        'Paman',
        'Bibi',
        'Lainnya',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}