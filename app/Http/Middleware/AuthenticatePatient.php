<?php

namespace App\Http\Middleware;

use App\Models\PatientSession;
use Closure;
use Illuminate\Http\Request;

class AuthenticatePatient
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

        $session = PatientSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session || ! $session->user || $session->user->role !== 'patient') {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        $request->attributes->set('patient_user', $session->user);
        $request->attributes->set('patient_session', $session);

        return $next($request);
    }
}
