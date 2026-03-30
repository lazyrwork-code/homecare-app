<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiKeyController extends Controller
{
    // List semua API key
    public function index()
    {
        $keys = ApiKey::latest()->get();

        return response()->json([
            'success' => true,
            'data'    => $keys,
        ]);
    }

    // Lihat detail 1 API key
    public function show(ApiKey $apiKey)
    {
        return response()->json([
            'success' => true,
            'data'    => $apiKey,
        ]);
    }

    // Generate API key baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:api_keys,name',
        ]);

        $apiKey = ApiKey::create([
            'name'      => $request->name,
            'key'       => Str::random(64),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dibuat.',
            'data'    => $apiKey,
        ], 201);
    }

    // Regenerate key (key baru, name tetap)
    public function regenerate(ApiKey $apiKey)
    {
        $apiKey->update([
            'key' => Str::random(64),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil di-regenerate.',
            'data'    => $apiKey->fresh(),
        ]);
    }

    // Aktifkan / nonaktifkan API key
    public function toggle(ApiKey $apiKey)
    {
        $apiKey->update([
            'is_active' => !$apiKey->is_active,
        ]);

        $status = $apiKey->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return response()->json([
            'success' => true,
            'message' => "API key berhasil {$status}.",
            'data'    => $apiKey->fresh(),
        ]);
    }

    // Hapus API key
    public function destroy(ApiKey $apiKey)
    {
        $apiKey->delete();

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dihapus.',
        ]);
    }
}