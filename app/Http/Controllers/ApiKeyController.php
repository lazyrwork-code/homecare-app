<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use Illuminate\Http\Request;

class ApiKeyController extends Controller
{
    // List semua key (tanpa plain key)
    public function index()
    {
        $keys = ApiKey::latest()->get();

        return response()->json([
            'success' => true,
            'data'    => $keys,
        ]);
    }

    // Generate key baru — plain key dikembalikan SEKALI
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:api_keys,name',
        ]);

        [$apiKey, $plain] = ApiKey::generate($request->name);

        return response()->json([
            'success'   => true,
            'message'   => 'API key berhasil dibuat.',
            'data'      => $apiKey,
            'plain_key' => $plain, // hanya muncul di response ini
        ], 201);
    }

    // Revoke (nonaktifkan)
    public function revoke(ApiKey $apiKey)
    {
        $apiKey->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dinonaktifkan.',
            'data'    => $apiKey->fresh(),
        ]);
    }

    // Hapus permanen
    public function destroy(ApiKey $apiKey)
    {
        $apiKey->delete();

        return response()->json([
            'success' => true,
            'message' => 'API key berhasil dihapus.',
        ]);
    }

    // Lihat detail 1 key
    public function show(ApiKey $apiKey)
    {
        return response()->json([
            'success' => true,
            'data'    => $apiKey,
        ]);
    }

    // Regenerate — generate plain key baru, name tetap
    public function regenerate(ApiKey $apiKey)
    {
        $plain = \Illuminate\Support\Str::random(64);

        $apiKey->update([
            'key'    => hash('sha256', $plain),
            'prefix' => substr($plain, 0, 8),
        ]);

        return response()->json([
            'success'   => true,
            'message'   => 'API key berhasil di-regenerate.',
            'data'      => $apiKey->fresh(),
            'plain_key' => $plain, // tampil sekali seperti saat generate
        ]);
    }

    // Toggle aktif / nonaktif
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
}