<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Enums\UserStatus;
use App\Filament\Admin\Resources\Users\Actions\UserAdminActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')
                            ->label('Nome')
                            ->weight(FontWeight::SemiBold)
                            ->searchable()
                            ->sortable(),
                        TextColumn::make('email')
                            ->label('E-mail')
                            ->color('gray')
                            ->size(TextSize::Small)
                            ->searchable(),
                    ])->space(1),
                    IconColumn::make('is_platform_admin')
                        ->label('Super administrador')
                        ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedShieldCheck : null)
                        ->color('primary')
                        ->tooltip(fn (bool $state): ?string => $state ? 'Super administrador' : null)
                        ->grow(false),
                    TextColumn::make('organizations_count')
                        ->label('Organizações')
                        ->counts('organizations')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->color('gray')
                        ->sortable()
                        ->grow(false),
                    TextColumn::make('last_login_at')
                        ->label('Último acesso')
                        ->since()
                        ->dateTimeTooltip()
                        ->placeholder('Nunca acessou')
                        ->color('gray')
                        ->sortable()
                        ->visibleFrom('lg'),
                    TextColumn::make('status')
                        ->label('Situação')
                        ->badge()
                        ->sortable()
                        ->grow(false),
                ])->from('md'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Situação')
                    ->options(UserStatus::class),
                TernaryFilter::make('is_platform_admin')
                    ->label('Super administrador'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make(UserAdminActions::make()),
            ]);
    }
}
