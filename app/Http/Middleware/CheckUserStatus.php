<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->is_active) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Your account is suspended.']);
            }

            return response()->json([
                'success' => false,
                'message' => 'Your account is suspended.',
                'code' => 'USER_SUSPENDED',
            ], 403);
        }

        return $next($request);
    }
}
