<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\Overview;
use App\Support\InitialsAvatarProvider;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('verwaltung')
            ->authGuard('admin')
            ->login(Login::class)
            ->loginRouteSlug('anmelden')
            ->multiFactorAuthentication([
                // One step (30 seconds) of clock difference is enough
                AppAuthentication::make()->recoverable()->codeWindow(1),
            ])
            ->favicon('/favicon.svg?v=3')
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors([
                // Petrol from docs/DESIGN.md; Color::hex() would turn it into a bright turquoise
                'primary' => [
                    50 => '#f0f7f6', 100 => '#e6f0ee', 200 => '#c3dcd9', 300 => '#93c0bc', 400 => '#5b9d9a', 500 => '#2b7a79',
                    600 => '#0f5c5c', 700 => '#0d4f4f', 800 => '#0c4141', 900 => '#12302f', 950 => '#0a1f1e',
                ],
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                Overview::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                // After Authenticate, which makes "admin" the guard this one looks at
                AuthenticateSession::class,
            ], isPersistent: true);
    }
}
