<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RatingCategory extends Model
{
    use SoftDeletes;

    protected $table = 'rating_category';

    protected $fillable = [
        'category_name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function ratings()
    {
        return $this->hasMany(Rating::class, 'rating_category_id');
    }
}