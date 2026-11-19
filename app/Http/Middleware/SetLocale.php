<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan bahasa antarmuka (D-031): parameter `lang` bila valid, lalu pilihan di session,
 * lalu default `APP_LOCALE`. Hanya nilai di `app.supported_locales` yang diterima.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales');
        $session = $request->hasSession() ? $request->session() : null;

        $requested = $request->query('lang');
        if (is_string($requested) && in_array($requested, $supported, true)) {
            $session?->put('locale', $requested);
            $locale = $requested;
        } else {
            $stored = $session?->get('locale');
            $locale = in_array($stored, $supported, true) ? $stored : config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
