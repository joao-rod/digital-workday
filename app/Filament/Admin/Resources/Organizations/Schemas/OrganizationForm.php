<?php

namespace App\Filament\Admin\Resources\Organizations\Schemas;

use App\Enums\DateFormat;
use App\Enums\TimeFormat;
use App\Models\Organization;
use App\Support\Tenancy\OrganizationDateTime;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Identificação')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('name')
                            ->label('Nome de exibição')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Endereço (slug)')
                            ->prefix('/app/')
                            ->helperText('Letras minúsculas, números e hífens.')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->notIn(Organization::RESERVED_SLUGS)
                            ->unique(ignoreRecord: true),
                        TextInput::make('legal_name')
                            ->label('Razão social')
                            ->maxLength(255),
                        TextInput::make('document')
                            ->label('CNPJ')
                            ->mask('99.999.999/9999-99')
                            ->placeholder('00.000.000/0000-00')
                            ->regex('/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/')
                            ->formatStateUsing(fn (?string $state): ?string => self::formatDocument($state))
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? preg_replace('/\D/', '', $state) : null),
                    ]),
                Section::make('Regional')
                    ->icon(Heroicon::OutlinedGlobeAmericas)
                    ->description('O administrador local pode alterar em Configurações gerais.')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Select::make('timezone')
                            ->label('Fuso horário')
                            ->options(OrganizationDateTime::timezoneOptions())
                            ->searchable()
                            ->required()
                            ->in(DateTimeZone::listIdentifiers())
                            ->default('America/Sao_Paulo'),
                        Select::make('date_format')
                            ->label('Formato de data')
                            ->options(DateFormat::class)
                            ->required()
                            ->default(DateFormat::DayMonthYear),
                        Select::make('time_format')
                            ->label('Formato de hora')
                            ->options(TimeFormat::class)
                            ->required()
                            ->default(TimeFormat::TwentyFourHours),
                    ]),
            ]);
    }

    public static function formatDocument(?string $digits): ?string
    {
        if (blank($digits) || strlen($digits) !== 14) {
            return $digits;
        }

        return vsprintf('%s.%s.%s/%s-%s', [
            substr($digits, 0, 2), substr($digits, 2, 3), substr($digits, 5, 3),
            substr($digits, 8, 4), substr($digits, 12, 2),
        ]);
    }
}
