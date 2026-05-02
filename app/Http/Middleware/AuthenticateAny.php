<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\UserSession;
use App\Models\CaregiverSession;

class AuthenticateAny
{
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
            $request->merge(['_authenticated_user' => $userSession->user, '_session' => $userSession]);
            return $next($request);
        }

        // Try caregiver session
        $caregiverSession = CaregiverSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($caregiverSession && $caregiverSession->user) {
            $allowedStatuses = ['active', 'pending', 'request_delete'];

            $profile = \App\Models\CaregiverProfile::where('user_id', $caregiverSession->user_id)->first();
            if (($caregiverSession->user->status && !in_array($caregiverSession->user->status, $allowedStatuses)) ||
                ($profile && !in_array($profile->status, $allowedStatuses))) {
                CaregiverSession::where('user_id', $caregiverSession->user_id)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
                return response()->json([
                    'message' => 'Akunmu belum aktif atau sedang dinonaktifkan.',
                ], 403);
            }
            $request->merge(['_authenticated_caregiver' => $profile, '_session' => $caregiverSession]);
            return $next($request);
        }

        return response()->json([
            'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
        ], 401);
    }
}