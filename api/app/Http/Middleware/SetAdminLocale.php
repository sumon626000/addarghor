<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    private const LOCALES = ['bn', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('admin_locale', 'bn');
        if (! in_array($locale, self::LOCALES, true)) {
            $locale = 'bn';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
