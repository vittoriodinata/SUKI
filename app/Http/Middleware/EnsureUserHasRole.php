<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = false;
        if ($user && $user->is_active) {
            foreach ($roles as $role) {
                $allowed = match ($role) {
                    'admin' => $user->role === 'admin',
                    'organizer' => $user->role !== 'admin' && $user->organizations()->exists(),
                    'student', 'user' => $user->role !== 'admin',
                    default => false,
                };
                if ($allowed) break;
            }
        }
        abort_unless($allowed, 403);

        return $next($request);
    }
}
