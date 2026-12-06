<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminLocale
{
    public const COOKIE = 'adda_admin_locale';
    public const LANGUAGES = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*', 'owner/*', 'livewire/*')) {
            return $next($request);
        }

        $original = app()->getLocale();
        $locale = $request->cookie(self::COOKIE);
        app()->setLocale(in_array($locale, self::LANGUAGES, true) ? $locale : 'bn');

        try {
            return $next($request);
        } finally {
            app()->setLocale($original);
        }
    }
}
