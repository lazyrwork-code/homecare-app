<?php

namespace App\Http\Controllers;

use App\Models\MenuGroup;

class MenuController extends Controller
{
    public function index()
    {
        $groups = MenuGroup::with(['items.subItems'])
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return response()->json($groups);
    }
}