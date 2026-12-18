<?php

namespace App\Filament\Concerns;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Configuração comum aos painéis: autenticação, identidade padrão e middleware.
 */
trait ConfiguresPanelDefaults
{
    protected function configureDefaults(Panel $panel): Panel
    {
        return $panel
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            ->brandName(fn (): string => (string) config('platform.name'))
            ->brandLogo(fn (): ?string => $this->platformAsset('platform.logo'))
            ->darkModeBrandLogo(fn (): ?string => $this->platformAsset('platform.logo_dark') ?? $this->platformAsset('platform.logo'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): ?string => $this->platformAsset('platform.favicon'))
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    private function platformAsset(string $key): ?string
    {
        $path = config($key);

        return is_string($path) && $path !== '' ? asset($path) : null;
    }
}
