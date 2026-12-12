<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the response language from the Accept-Language header (ar | en).
 * Falls back to the application default locale (ar).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('library.supported_locales');
        $default = config('app.locale');

        $locale = $request->hasHeader('Accept-Language')
            ? $request->getPreferredLanguage($supported)
            : $default;

        app()->setLocale(in_array($locale, $supported, true) ? $locale : $default);

        $response = $next($request);
        $response->headers->set('Content-Language', app()->getLocale());

        return $response;
    }
}
