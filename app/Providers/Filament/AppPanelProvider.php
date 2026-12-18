<?php

namespace App\Providers\Filament;

use App\Filament\Concerns\ConfiguresPanelDefaults;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;

/**
 * Painel das organizações. A tenancy é configurada na tarefa 04.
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
            ->colors([
                'primary' => Color::Blue,
            ])
            ->viteTheme('resources/css/filament/app/theme.css')
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets');

        return $this->configureDefaults($panel);
    }
}
