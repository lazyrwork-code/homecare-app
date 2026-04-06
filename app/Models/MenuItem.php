<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_group_id', 'parent_id', 'name',
        'path', 'icon', 'is_new', 'is_pro', 'is_active', 'order'
    ];

    protected $casts = [
        'is_new'    => 'boolean',
        'is_pro'    => 'boolean',
        'is_active' => 'boolean',
    ];

    public function subItems()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')
                    ->where('is_active', true)
                    ->orderBy('order');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'menu_item_role')
            ->withPivot('permissions');
    }

    public function userOverrides()
    {
        return $this->belongsToMany(User::class, 'menu_item_user', 'menu_item_id', 'user_id')
                    ->withPivot('is_allowed');
    }
}