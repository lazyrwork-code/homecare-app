<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;

class ValidateApiKey
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            return response()->noContent(); // 204
        }

        $token = $request->header('X-API-KEY');

        if (!$token) {
            return response()->json(['message' => 'API key missing.'], 401);
        }

        $apiKey = ApiKey::where('key', hash('sha256', $token)) // hash dulu sebelum compare
                        ->where('is_active', true)
                        ->first();

        if (!$apiKey) {
            return response()->json(['message' => 'Invalid or inactive API key.'], 403);
        }

        // Catat kapan terakhir dipakai
        $apiKey->updateQuietly(['last_used_at' => now()]);

        return $next($request);
    }
}