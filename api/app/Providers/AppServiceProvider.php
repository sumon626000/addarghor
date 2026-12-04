<?php

namespace App\Providers;

use App\Enums\StaffPermission;
use App\Models\AuditLog;
use App\Models\MemberAccessToken;
use App\Models\Role;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Services\AuditLogger;
use App\Services\LocalSmsProvider;
use App\Services\SmsProvider;
use App\Services\UnavailableSmsProvider;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsProvider::class, fn () => app()->environment('local', 'testing')
            ? new LocalSmsProvider
            : new UnavailableSmsProvider);
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(MemberAccessToken::class);
        config(['sanctum.guard' => [], 'sanctum.last_used_at' => false]);
        foreach (StaffPermission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $user->hasPermissionTo($permission),
            );
        }

        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && $event->user->isStaff()) {
                app(AuditLogger::class)->record(
                    'staff.login',
                    $event->user,
                    after: ['role' => $event->user->role->name],
                    actor: $event->user,
                );
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && $event->user->isStaff()) {
                app(AuditLogger::class)->record(
                    'staff.logout',
                    $event->user,
                    before: ['role' => $event->user->role->name],
                    actor: $event->user,
                );
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && $event->user->isStaff()) {
                app(AuditLogger::class)->record(
                    'staff.login_failed',
                    $event->user,
                    before: ['role' => $event->user->role->name],
                    actor: $event->user,
                );
            }
        });

        User::updated(function (User $user): void {
            $auditLogger = app(AuditLogger::class);

            if ($user->wasChanged('app_authentication_secret')) {
                $auditLogger->record(
                    'staff.two_factor_changed',
                    $user,
                    before: ['enabled' => filled($user->getRawOriginal('app_authentication_secret'))],
                    after: ['enabled' => filled($user->getAppAuthenticationSecret())],
                    actor: $user,
                );
            }

            if ($user->wasChanged('app_authentication_recovery_codes')) {
                $auditLogger->record(
                    'staff.two_factor_recovery_codes_changed',
                    $user,
                    actor: $user,
                );
            }
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(
                (int) config('api.rate_limit_per_minute', 60),
            )->by($key);
        });
    }
}
