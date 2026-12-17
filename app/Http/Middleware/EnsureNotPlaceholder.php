<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun placeholder tidak boleh punya sesi aktif: sesi/cookie remember-me lama ikut dicabut.
 */
class EnsureNotPlaceholder
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isPlaceholder()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->header('X-Livewire') || $request->expectsJson()) {
                abort(401);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
