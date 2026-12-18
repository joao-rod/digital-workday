<?php

namespace App\Filament\App\Resources\Users\Tables;

use App\Filament\App\Resources\Users\Actions\MembershipActions;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                    TextColumn::make('roles.name')
                        ->label('Papéis')
                        ->badge()
                        ->color('primary')
                        ->placeholder('Sem papel')
                        ->visibleFrom('md'),
                    TextColumn::make('last_login_at')
                        ->label('Último acesso')
                        ->since()
                        ->dateTimeTooltip()
                        ->placeholder('Convite pendente')
                        ->color('gray')
                        ->sortable()
                        ->visibleFrom('lg'),
                    TextColumn::make('membership_is_active')
                        ->label('Acesso')
                        ->badge()
                        ->state(fn (User $record): string => self::accessLabel($record))
                        ->color(fn (string $state): string => $state === 'Ativo' ? 'success' : 'danger')
                        ->grow(false),
                ])->from('md'),
            ])
            ->filters([
                TernaryFilter::make('membership_is_active')
                    ->label('Acesso')
                    ->trueLabel('Ativos')
                    ->falseLabel('Bloqueados')
                    ->queries(
                        true: fn (Builder $query) => self::whereMembership($query, true),
                        false: fn (Builder $query) => self::whereMembership($query, false),
                    ),
            ])
            ->recordActions([
                ActionGroup::make(MembershipActions::make()),
            ]);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private static function whereMembership(Builder $query, bool $active): Builder
    {
        return $query->whereHas('organizations', fn (Builder $query) => $query
            ->whereKey(Filament::getTenant()?->getKey())
            ->where('organization_user.is_active', $active));
    }

    private static function accessLabel(User $record): string
    {
        if (! $record->isActive()) {
            return "{$record->status->getLabel()} na plataforma";
        }

        return $record->getAttribute('membership_is_active') ? 'Ativo' : 'Bloqueado';
    }
}
