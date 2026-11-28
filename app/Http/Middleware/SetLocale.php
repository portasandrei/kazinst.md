<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        $locale ??= config('shop.default_locale');
        app()->setLocale($locale);
        $request->attributes->set('locale', $locale);

        return $next($request);
    }
}
