<?php

namespace App\Http\Controllers;

use App\Models\MenuGroup;

class MenuController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/menus",
     *     tags={"Menus"},
     *     summary="Ambil daftar menu aktif",
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index()
    {
        $groups = MenuGroup::with(['items.subItems'])
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        return response()->json($groups);
    }
}
