<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisitNoteMedication extends Model
{
    use HasFactory;

    protected $fillable = [
        'visit_note_id',
        'nama_obat',
        'dosis',
        'cara_pemberian',
    ];

    /**
     * Get the visit note that owns the medication.
     */
    public function visitNote(): BelongsTo
    {
        return $this->belongsTo(VisitNote::class);
    }
}
