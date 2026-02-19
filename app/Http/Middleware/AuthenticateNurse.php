<?php

namespace App\Http\Middleware;

use App\Models\NurseSession;
use Closure;
use Illuminate\Http\Request;

class AuthenticateNurse
{
    public function handle(Request $request, Closure $next)
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 401);
        }

        $token = substr($authorization, 7);

        $session = NurseSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session || ! $session->user || $session->user->role !== 'nurse') {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        $request->attributes->set('nurse_user', $session->user);
        $request->attributes->set('nurse_session', $session);

        return $next($request);
    }
}

