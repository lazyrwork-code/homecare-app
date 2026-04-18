<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeInput
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // List of fields yang perlu di-sanitize (text fields yang rawan XSS)
        $sanitizeFields = [
            'nama',
            'catatan_umum',
            'keluhan',
            'notes',
            'label',
            'street_address',
            'district',
            'sub_district',
            'city',
            'province',
            'description',
            'home_address',
            'work_address',
        ];

        // Sanitize input
        $input = $request->all();
        
        foreach ($input as $key => $value) {
            if (in_array($key, $sanitizeFields) && is_string($value)) {
                // Hapus tag HTML/JS berbahaya, tapi jangan encode karakter biasa
                $input[$key] = strip_tags($value);
            }
        }

        // Update request dengan sanitized input
        $request->merge($input);

        return $next($request);
    }
}
