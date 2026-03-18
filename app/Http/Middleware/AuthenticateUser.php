<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;

class AuthenticateUser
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

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session || ! $session->user || $session->user->role !== 'pengguna') {
            return response()->json([
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
            ], 401);
        }

        if ($session->user->status && $session->user->status !== 'active') {
            UserSession::where('user_id', $session->user_id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
            return response()->json([
                'message' => 'Akunmu belum aktif atau sedang dinonaktifkan.',
            ], 403);
        }

        $request->attributes->set('user_user', $session->user);
        $request->attributes->set('user_session', $session);

        return $next($request);
    }
}
