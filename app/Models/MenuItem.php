<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_group_id', 'parent_id', 'name',
        'path', 'icon', 'is_new', 'is_pro', 'is_active', 'order'
    ];

    public function subItems()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')
                    ->where('is_active', true)
                    ->orderBy('order');
    }
}