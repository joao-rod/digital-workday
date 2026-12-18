<?php

namespace App\Filament\Admin\Resources\Users\RelationManagers;

use App\Actions\Users\AssignMemberRoles;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrganizationsRelationManager extends RelationManager
{
    protected static string $relationship = 'organizations';

    protected static ?string $title = 'Organizações vinculadas';

    protected static ?string $modelLabel = 'organização';

    protected static ?string $pluralModelLabel = 'organizações';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')
                            ->label('Nome')
                            ->weight(FontWeight::SemiBold)
                            ->searchable(),
                        TextColumn::make('slug')
                            ->label('Endereço')
                            ->formatStateUsing(fn (string $state): string => "/app/{$state}")
                            ->color('gray')
                            ->size(TextSize::Small),
                    ])->space(1),
                    TextColumn::make('status')
                        ->label('Situação da organização')
                        ->badge()
                        ->grow(false),
                    IconColumn::make('is_active')
                        ->label('Vínculo ativo')
                        ->boolean()
                        ->tooltip(fn (bool $state): string => $state ? 'Vínculo ativo' : 'Vínculo inativo')
                        ->grow(false),
                ])->from('md'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Vincular organização')
                    ->after(function (array $data): void {
                        /** @var User $user */
                        $user = $this->getOwnerRecord();

                        app(AssignMemberRoles::class)->handle(Organization::query()->findOrFail($data['recordId']), $user);
                    })
                    ->recordSelectSearchColumns(['name', 'slug'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_active')
                            ->label('Vínculo ativo')
                            ->default(true),
                    ]),
            ])
            ->recordActions([
                Action::make('toggleMembership')
                    ->label(fn (Organization $record): string => $record->getAttribute('is_active') ? 'Desativar vínculo' : 'Ativar vínculo')
                    ->icon(fn (Organization $record): Heroicon => $record->getAttribute('is_active') ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Organization $record): string => $record->getAttribute('is_active') ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Organization $record): void {
                        /** @var User $user */
                        $user = $this->getOwnerRecord();

                        $user->organizations()->updateExistingPivot($record->getKey(), [
                            'is_active' => ! $record->getAttribute('is_active'),
                        ]);
                    }),
                DetachAction::make()->label('Desvincular'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()->label('Desvincular selecionados'),
                ]),
            ]);
    }
}
