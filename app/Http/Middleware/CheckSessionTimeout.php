<?php
// app/Http/Middleware/CheckSessionTimeout.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckSessionTimeout
{
    protected int $idleTimeout = 1800;

    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $lastActivity = $request->session()->get('last_activity');

            if ($lastActivity && (time() - $lastActivity) > $this->idleTimeout) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return response()->json([
                    'success' => false,
                    'message' => 'Sesi berakhir karena tidak aktif.',
                    'reason'  => 'idle_timeout',
                ], 401);
            }

            $request->session()->put('last_activity', time());
        }

        return $next($request);
    }
}