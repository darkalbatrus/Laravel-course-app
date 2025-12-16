<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class Authentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $token = $request->header('auth_token');

        if (!$token) {
            return response()->json([
                'success' => false,
                'error' => 'توکن احراز هویت نشده است'
            ]);
        }

        $accessToken = PersonalAccessToken::findToken($token);

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'error' => 'توکن نامعتبر است'
            ]);
        }

        // if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
        //     return response()->json([
        //         'success' => false,
        //         'error' => 'توکن منقضی شده است'
        //     ]);
        // }

        $user = $accessToken->tokenable;

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => 'کاربر یافت نشد'
            ]);
        }

        if (!empty($roles) && !in_array($user->role, $roles)) {
            return response()->json([
                'success' => false,
                'error' => 'شما اجازه دسترسی به این بخش را ندارید'
            ]);
        }

        Auth::login($user);

        return $next($request);
    }
}
