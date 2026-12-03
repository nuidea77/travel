<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Api\Admin\AuthController;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        $user = $token
            ? User::where('api_token', hash('sha256', $token))
                ->where(fn ($q) => $q->whereNull('api_token_expires_at')->orWhere('api_token_expires_at', '>', now()))
                ->first()
            : null;

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // sliding session: while the admin keeps working the token is
        // renewed, so nobody is signed out in the middle of editing a tour
        if ($user->api_token_expires_at && $user->api_token_expires_at->lt(now()->addDays(AuthController::TOKEN_DAYS - 1))) {
            $user->forceFill(['api_token_expires_at' => now()->addDays(AuthController::TOKEN_DAYS)])->saveQuietly();
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
