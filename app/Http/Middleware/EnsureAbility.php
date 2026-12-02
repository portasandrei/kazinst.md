<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();
        // Roles without the dashboard (e.g. chat operators) land on their own first screen.
        if ($ability === 'dashboard' && $user?->hasAbility('panel') && ! $user->hasAbility('dashboard')) {
            return redirect($user->adminHome());
        }
        abort_unless($user && $user->hasAbility($ability), 403, 'Nu aveți acces la această secțiune.');

        return $next($request);
    }
}
