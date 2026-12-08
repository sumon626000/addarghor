<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\MemberResource;
use App\Filament\Resources\MusicTrackResource;
use App\Http\Middleware\AdminLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName(fn () => __('admin.brand'))
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.75rem')
            ->favicon(fn () => asset('adda-admin-logo.png'))
            ->font('Hind Siliguri')
            ->colors(['primary' => Color::hex('#5a1a0a')])
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.styles'))
            ->renderHook(PanelsRenderHook::TOPBAR_END, fn () => view('filament.language', ['placement' => 'topbar']))
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.language', ['placement' => 'login']))
            ->pages([Dashboard::class])
            ->resources([MemberResource::class, MusicTrackResource::class])
            ->navigationItems([
                NavigationItem::make('operations')->label(fn () => __('admin.operations'))->icon('heroicon-o-calendar-days')->url(fn () => url('/owner/operations')),
                NavigationItem::make('packages')->label(fn () => __('admin.packages'))->icon('heroicon-o-rectangle-stack')->url(fn () => url('/owner/packages')),
                NavigationItem::make('memberships')->label(fn () => __('admin.memberships'))->icon('heroicon-o-ticket')->url(fn () => url('/owner/memberships')),
                NavigationItem::make('payment-review')->label(fn () => __('admin.payment_review'))->icon('heroicon-o-banknotes')->url(fn () => url('/owner/payments')),
                NavigationItem::make('website-content')->label(fn () => __('admin.website_content'))->icon('heroicon-o-document-text')->url(fn () => url('/owner/cms')),
                NavigationItem::make('app-navigation')->label(fn () => __('admin.navigation_settings'))->icon('heroicon-o-bars-3')->url(fn () => route('owner.navigation')),
                NavigationItem::make('reports')->label(fn () => __('admin.reports'))->icon('heroicon-o-chart-bar')->url(fn () => url('/owner/analytics')),
                NavigationItem::make('moderation')->label(fn () => __('moderation.title'))->icon('heroicon-o-shield-check')->url(fn () => route('moderation.index')),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AdminLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                ValidateCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
