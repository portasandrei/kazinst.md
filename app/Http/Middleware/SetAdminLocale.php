<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel language: the signed-in user's choice, else the one picked on the sign-in page, else English.
 * Registered as Livewire persistent middleware, so component updates keep the same language.
 */
class SetAdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->admin_locale ?? $request->session()->get('admin_locale', 'en');
        if (! array_key_exists($locale, User::ADMIN_LOCALES)) {
            $locale = 'en';
        }
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
