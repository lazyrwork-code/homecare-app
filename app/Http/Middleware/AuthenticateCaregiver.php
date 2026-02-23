<?php

namespace App\Http\Middleware;

use App\Models\CaregiverSession;
use Closure;
use Illuminate\Http\Request;

class AuthenticateCaregiver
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

        $session = CaregiverSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session || ! $session->user || $session->user->role !== 'caregiver') {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        $request->attributes->set('caregiver_user', $session->user);
        $request->attributes->set('caregiver_session', $session);

        return $next($request);
    }
}
