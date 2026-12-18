<?php

namespace App\Filament\App\Pages\Tenancy;

use App\Enums\DateFormat;
use App\Enums\TimeFormat;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\OrganizationDateTime;
use DateTimeZone;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditOrganizationSettings extends EditTenantProfile
{
    protected static ?string $slug = 'configuracoes';

    public static function getLabel(): string
    {
        return 'Configurações gerais';
    }

    /**
     * Temporary: any active member. Task 06 restricts it to local admins.
     */
    public static function canView(Model $tenant): bool
    {
        $user = Filament::auth()->user();

        return $tenant instanceof Organization
            && $user instanceof User
            && $user->canAccessTenant($tenant);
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
