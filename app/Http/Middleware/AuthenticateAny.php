<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\UserSession;
use App\Models\CaregiverSession;

class AuthenticateAny
{
    /**
     * Handle an incoming request.
     * 
     * Authenticate untuk kedua role (User atau Caregiver)
     * Bisa digunakan untuk endpoint generic yang accessible oleh semua role
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization');

        if (!$authorization || !str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 401);
        }

        $token = substr($authorization, 7);

        // Try user session first
        $userSession = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($userSession && $userSession->user) {
            if ($userSession->user->status && $userSession->user->status !== 'active') {
                UserSession::where('user_id', $userSession->user_id)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
                return response()->json([
                    'message' => 'Akunmu belum aktif atau sedang dinonaktifkan.',
                ], 403);
            }
            // Store session info di request untuk digunakan controller
            $request->merge(['_authenticated_user' => $userSession->user, '_session' => $userSession]);
            return $next($request);
        }

        // Try caregiver session
        $caregiverSession = CaregiverSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($caregiverSession && $caregiverSession->user) {
            $profile = \App\Models\CaregiverProfile::where('user_id', $caregiverSession->user_id)->first();
            if (($caregiverSession->user->status && $caregiverSession->user->status !== 'active') || ($profile && $profile->status !== 'active')) {
                CaregiverSession::where('user_id', $caregiverSession->user_id)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
                return response()->json([
                    'message' => 'Akunmu belum aktif atau sedang dinonaktifkan.',
                ], 403);
            }
            // Store session info di request untuk digunakan controller
            $request->merge(['_authenticated_caregiver' => $profile, '_session' => $caregiverSession]);
            return $next($request);
        }

        return response()->json([
            'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
        ], 401);
    }
}
