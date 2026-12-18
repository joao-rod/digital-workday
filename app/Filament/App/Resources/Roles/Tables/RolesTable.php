<?php

namespace App\Filament\App\Resources\Roles\Tables;

use App\Models\Role;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->orderByRaw('`key` is null')->orderBy('name'))
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')
                            ->label('Nome')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(),
                        TextColumn::make('description')
                            ->state(fn (Role $record): ?string => $record->key?->getDescription())
                            ->color('gray')
                            ->size(TextSize::Small),
                    ])->space(1),
                    TextColumn::make('kind')
                        ->label('Tipo')
                        ->badge()
                        ->state(fn (Role $record): string => match (true) {
                            $record->isLocked() => 'Acesso total',
                            $record->isDefault() => 'Padrão',
                            default => 'Personalizado',
                        })
                        ->color(fn (string $state): string => $state === 'Personalizado' ? 'gray' : 'primary')
                        ->grow(false),
                    TextColumn::make('permissions_count')
                        ->label('Permissões')
                        ->counts('permissions')
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->color('gray')
                        ->grow(false),
                    TextColumn::make('users_count')
                        ->label('Usuários')
                        ->counts('users')
                        ->icon(Heroicon::OutlinedUsers)
                        ->color('gray')
                        ->grow(false),
                ])->from('md'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Os usuários com este papel perdem as permissões dele.'),
            ]);
    }
}
