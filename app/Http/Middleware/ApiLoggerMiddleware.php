<?php

namespace App\Http\Middleware;

use App\Models\ApiLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiLoggerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $duration = round((microtime(true) - $start) * 1000, 2);

        // Header yang mau di-exclude (sensitif)
        $excludedHeaders = ['authorization', 'cookie', 'x-csrf-token'];

        $headers = collect($request->headers->all())
            ->except($excludedHeaders)
            ->toArray();

        // Field yang mau di-exclude dari body (sensitif)
        $excludedFields = ['password', 'password_confirmation', 'token', 'id_token'];

        $requestBody = collect($request->except($excludedFields))->toArray();

        // Parse response body
        $responseBody = null;
        $content = $response->getContent();
        if ($content) {
            $decoded = json_decode($content, true);
            $responseBody = json_last_error() === JSON_ERROR_NONE ? $decoded : $content;
        }

        ApiLog::create([
            'method'           => $request->method(),
            'url'              => $request->fullUrl(),
            'ip'               => $request->ip(),
            'user_id'          => $request->user()?->id,
            'headers'          => $headers,
            'request_body'     => $requestBody,
            'response_body'    => $responseBody,
            'status_code'      => $response->getStatusCode(),
            'response_time_ms' => $duration,
        ]);

        return $response;
    }
}