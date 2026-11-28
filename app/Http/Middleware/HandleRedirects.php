<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Applies admin-managed 301/302 redirects (kept for old WordPress URLs) before a 404 is returned. */
class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($response->getStatusCode() !== 404) {
            return $response;
        }
        $path = '/'.trim(rawurldecode($request->path()), '/');
        $map = Cache::rememberForever('redirects', fn () => Redirect::pluck('to', 'from')->all());
        if (isset($map[$path])) {
            Redirect::where('from', $path)->increment('hits');
            $code = (int) Redirect::where('from', $path)->value('code') ?: 301;

            return redirect($map[$path], $code);
        }

        return $response;
    }
}
