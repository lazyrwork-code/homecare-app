<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak ditemukan.',
            ], 401);
        }

        $token = substr($authorization, 7);

        $session = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session || ! $session->user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $user = $session->user;

        if ($user->role !== 'pengguna') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        if ($user->status !== 'active') {
            UserSession::where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return response()->json([
                'success' => false,
                'message' => 'Akunmu sedang dinonaktifkan. Silakan hubungi tim kami.',
            ], 403);
        }

        // Update last_used_at
        $session->last_used_at = now();
        $session->save();

        // Inject ke request — standar Laravel
        $request->setUserResolver(fn() => $user);

        // Simpan session juga supaya controller bisa akses kalau perlu
        $request->attributes->set('session', $session);

        return $next($request);
    }
}