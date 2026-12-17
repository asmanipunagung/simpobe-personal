<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        foreach ($roles as $role) {
            $allowed = match ($role) {
                'admin' => $user->isAdmin(),
                'kaprodi_or_setara' => $user->isKaprodiOrSetara(),
                default => false,
            };

            if ($allowed) {
                return $next($request);
            }
        }

        abort(403);
    }
}
