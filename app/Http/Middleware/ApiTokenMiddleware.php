<?php

namespace App\Http\Middleware;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if ($bearer !== null && $bearer !== '') {
            $accessToken = PersonalAccessToken::findToken($bearer);
            if ($accessToken && (!$accessToken->expires_at || $accessToken->expires_at->isFuture())) {
                $user = $accessToken->tokenable;
                if ($user instanceof User) {
                    $accessToken->forceFill(['last_used_at' => now()])->save();
                    $user->withAccessToken($accessToken);
                    $request->setUserResolver(fn () => $user);

                    return $next($request);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Invalid or revoked Bearer token.',
            ], 401);
        }

        // Allow authenticated web session for same-origin browser requests when no Bearer header is sent
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();
            $request->setUserResolver(fn () => $user);
            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthenticated. Valid Bearer token required.',
        ], 401);
    }
}
