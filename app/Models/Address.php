<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Address extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'addressable_type',
        'addressable_id',
        'label',
        'street_address',
        'district',
        'sub_district',
        'city',
        'province',
        'postal_code',
        'country',
        'notes',
        'is_primary',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /**
     * Get the addressable model that owns the address (User, CaregiverProfile, or other models).
     */
    public function addressable(): MorphTo
    {
        return $this->morphTo();
    }
}
