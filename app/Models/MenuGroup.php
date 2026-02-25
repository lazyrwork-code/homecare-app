<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuGroup extends Model
{
    protected $fillable = ['title', 'order', 'is_active'];

    public function items()
    {
        return $this->hasMany(MenuItem::class)
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('order');
    }
}