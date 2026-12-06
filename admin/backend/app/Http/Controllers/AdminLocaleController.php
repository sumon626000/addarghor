<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdminLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminLocaleController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(AdminLocale::LANGUAGES)],
            'return_to' => ['required', 'string', 'max:2048'],
        ]);

        $parts = parse_url($data['return_to']);
        abort_unless(
            is_array($parts)
                && ! array_diff(array_keys($parts), ['path', 'query'])
                && preg_match('~\A/(?:admin|owner)(?:/[a-z-]+)*\z~', $parts['path'] ?? ''),
            400,
        );

        return redirect($data['return_to'])->withCookie(cookie(
            AdminLocale::COOKIE, $data['locale'], 365 * 24 * 60, '/',
            null, $request->isSecure(), true, false, 'lax',
        ));
    }
}
