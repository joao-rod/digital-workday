<?php

namespace App\Filament\Admin\Resources\Organizations\Tables;

use App\Enums\OrganizationStatus;
use App\Filament\Admin\Resources\Organizations\Actions\OrganizationStatusActions;
use App\Filament\Admin\Resources\Organizations\Schemas\OrganizationForm;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrganizationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                // Stacks into a card per row below md.
                Split::make([
                    Stack::make([
                        TextColumn::make('name')
                            ->label('Nome')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(['name', 'legal_name', 'slug'])
                            ->sortable(),
                        TextColumn::make('slug')
                            ->label('Endereço')
                            ->formatStateUsing(fn (string $state): string => "/app/{$state}")
                            ->color('gray')
                            ->size(TextSize::Small),
                    ])->space(1),
                    TextColumn::make('document')
                        ->label('CNPJ')
                        ->formatStateUsing(fn (?string $state): ?string => OrganizationForm::formatDocument($state))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->color('gray')
                        ->searchable()
                        ->visibleFrom('lg'),
                    TextColumn::make('active_users_count')
                        ->label('Usuários ativos')
                        ->counts('activeUsers')
                        ->icon(Heroicon::OutlinedUsers)
                        ->color('gray')
                        ->sortable()
                        ->grow(false),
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
                    ->options(OrganizationStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make(OrganizationStatusActions::make()),
            ]);
    }
}
