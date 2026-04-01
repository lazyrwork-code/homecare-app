<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $fillable = [
        'name',
        'key',
        'prefix',
        'is_active',
        'last_used_at',
    ];

    protected $hidden = ['key']; // hash SHA-256 tidak pernah keluar ke JSON response

    protected $casts = [
        'is_active'    => 'boolean',
        'last_used_at' => 'datetime',
    ];

    /**
     * Generate API key baru.
     * @return array[$model, $plainKey]
     */
    public static function generate(string $name): array
    {
        $plain = Str::random(64);

        $model = self::create([
            'name'      => $name,
            'key'       => hash('sha256', $plain),
            'prefix'    => substr($plain, 0, 8),
            'is_active' => true,
        ]);

        return [$model, $plain];
    }
}