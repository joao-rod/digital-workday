<?php

namespace App\Providers;

use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\OrganizationDateTime;
use Carbon\CarbonImmutable;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Scoped: reset after every request and queue job, so the context never leaks.
        $this->app->scoped(CurrentOrganization::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureModels();
        $this->configureDates();
        $this->configureDatabase();
        $this->configureOrganizationFormatting();
    }

    private function configureModels(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }

    private function configureDates(): void
    {
        Date::use(CarbonImmutable::class);
    }

    private function configureDatabase(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    /**
     * Closures are evaluated on every render, so the current organization applies.
     */
    private function configureOrganizationFormatting(): void
    {
        FilamentTimezone::set(fn (): string => app(OrganizationDateTime::class)->timezone());

        $formats = fn (Table|Schema $component) => $component
            ->defaultDateDisplayFormat(fn (): string => app(OrganizationDateTime::class)->dateFormat())
            ->defaultTimeDisplayFormat(fn (): string => app(OrganizationDateTime::class)->timeFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => app(OrganizationDateTime::class)->dateTimeFormat());

        Table::configureUsing($formats);
        Schema::configureUsing($formats);
    }
}
