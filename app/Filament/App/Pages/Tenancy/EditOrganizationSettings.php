<?php

namespace App\Filament\App\Pages\Tenancy;

use App\Enums\DateFormat;
use App\Enums\TimeFormat;
use App\Support\Tenancy\OrganizationDateTime;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Access comes from OrganizationPolicy::update (EditTenantProfile::canView).
 */
class EditOrganizationSettings extends EditTenantProfile
{
    protected static ?string $slug = 'configuracoes';

    public static function getLabel(): string
    {
        return 'Configurações gerais';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Regional')
                ->icon(Heroicon::OutlinedGlobeAmericas)
                ->description('Datas e horas são exibidas neste fuso e nestes formatos.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('timezone')
                        ->label('Fuso horário')
                        ->options(OrganizationDateTime::timezoneOptions())
                        ->searchable()
                        ->required()
                        ->in(DateTimeZone::listIdentifiers())
                        ->columnSpanFull(),
                    Select::make('date_format')
                        ->label('Formato de data')
                        ->options(DateFormat::class)
                        ->required(),
                    Select::make('time_format')
                        ->label('Formato de hora')
                        ->options(TimeFormat::class)
                        ->required(),
                ]),
        ]);
    }
}
