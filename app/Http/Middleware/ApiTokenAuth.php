<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi (Bearer) tidak ditemukan.',
            ], 401);
        }

        $hashed = hash('sha256', $bearer);
        $apiToken = ApiToken::with('user')->where('token', $hashed)->first();

        if (! $apiToken || ! $apiToken->user || ! $apiToken->user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Token tidak valid atau akun tidak aktif.',
            ], 401);
        }

        if ($apiToken->expires_at && $apiToken->expires_at->isPast()) {
            $apiToken->delete();

            return response()->json([
                'success' => false,
                'message' => 'Token sudah kedaluwarsa. Silakan login kembali.',
            ], 401);
        }

        $apiToken->forceFill(['last_used_at' => now()])->saveQuietly();
        Auth::setUser($apiToken->user);
        $request->attributes->set('api_token', $apiToken);

        return $next($request);
    }
}

