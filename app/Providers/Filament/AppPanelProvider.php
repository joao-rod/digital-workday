<?php

namespace App\Providers\Filament;

use App\Filament\App\Pages\Auth\AcceptInvitation;
use App\Filament\App\Pages\Tenancy\EditOrganizationSettings;
use App\Filament\Concerns\ConfiguresPanelDefaults;
use App\Http\Middleware\EnsureOrganizationIsActive;
use App\Http\Middleware\SetCurrentOrganization;
use App\Models\Organization;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Support\Facades\Route;

/**
 * Tenant middleware is persistent so it also runs on Livewire requests.
 */
class AppPanelProvider extends PanelProvider
{
    use ConfiguresPanelDefaults;

    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('app')
            ->path('app')
            ->viteTheme('resources/css/filament/app/theme.css')
            ->tenant(Organization::class, slugAttribute: 'slug', ownershipRelationship: 'organization')
            ->tenantProfile(EditOrganizationSettings::class)
            ->routes(fn () => Route::get('invitation', AcceptInvitation::class)->name('auth.invitation'))
            ->tenantMiddleware([
                EnsureOrganizationIsActive::class,
                SetCurrentOrganization::class,
            ], isPersistent: true)
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets');

        // The profile route lives outside the tenant, so the full layout (with
        // the tenant menu) cannot render there.
        return $this->configureDefaults($panel)
            ->profile(isSimple: true);
    }
}
