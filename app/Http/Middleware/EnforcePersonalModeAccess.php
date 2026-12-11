<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePersonalModeAccess
{
    /**
     * Rute publik bawaan SimpOBE yang dikunci saat mode personal aktif.
     */
    private const LOCKED_PUBLIC_PATHS = [
        'informasi-kurikulum',
        'panduan',
        'panduan/download',
        'lihat/pengunjung',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('simpobe.personal_mode', false)) {
            return $next($request);
        }

        if ($request->is('register') || $request->is('register/*')) {
            abort(404);
        }

        if ($request->is('/')) {
            return $request->user()
                ? redirect()->route('dashboard')
                : redirect()->route('login');
        }

        if (! $request->user()) {
            foreach (self::LOCKED_PUBLIC_PATHS as $path) {
                if ($request->is($path) || $request->is($path.'/*')) {
                    return redirect()->guest(route('login'));
                }
            }

            if ($request->is('rps/*/pdf') || $request->is('rps/*/manual')) {
                return redirect()->guest(route('login'));
            }
        }

        return $next($request);
    }
}
