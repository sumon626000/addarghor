<?php

namespace App\Http\Middleware;

use App\Enums\StaffRole;
use App\Models\HelpArticle;
use App\Models\MemberAccessToken;
use App\Models\User;
use App\Services\OperationsAnalytics;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Guard;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = new Guard(auth(), provider: 'users', trackLastUsedAt: false);
        $user = $guard($request);
        abort_unless($user instanceof User && $user->hasRole(StaffRole::Member), 401);
        $session = $user->currentAccessToken();
        abort_unless($session instanceof MemberAccessToken, 401);

        $request->setUserResolver(fn () => $user);
        $request->attributes->set('member_session', $session);
        if ($user->consented_at !== null) {
            app(OperationsAnalytics::class)->recordActivity($user->id);
        }

        if ($user->consented_at !== null && ! $request->is('api/v1/me', 'api/v1/me/*', 'api/v1/auth/*',
            'api/v1/policies/*', 'api/v1/tickets', 'api/v1/tickets/*', 'api/v1/orders', 'api/v1/orders/*',
            'api/v1/receipts/*', 'api/v1/payments/*') && HelpArticle::needsConsent($user->id)) {
            abort(403);
        }

        return $next($request);
    }
}
