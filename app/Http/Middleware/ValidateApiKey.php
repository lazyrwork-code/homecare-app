<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;

class ValidateApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-API-KEY');

        if (!$token) {
            return response()->json(['message' => 'API key missing.'], 401);
        }

        $apiKey = ApiKey::where('key', $token)
                        ->where('is_active', true)
                        ->first();

        if (!$apiKey) {
            return response()->json(['message' => 'Invalid or inactive API key.'], 403);
        }

        return $next($request);
    }
}