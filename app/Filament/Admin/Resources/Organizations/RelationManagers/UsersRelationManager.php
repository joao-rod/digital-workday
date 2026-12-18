<?php

namespace App\Filament\Admin\Resources\Organizations\RelationManagers;

use App\Actions\Users\AssignMemberRoles;
use App\Filament\Actions\AssignRolesAction;
use App\Filament\Actions\InviteUserAction;
use App\Models\Organization;
use App\Models\Role;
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

/**
 * "Vincular" links an existing account; "Convidar" also creates one by email.
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $title = 'Usuários vinculados';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $pluralModelLabel = 'usuários';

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
                        TextColumn::make('email')
                            ->label('E-mail')
                            ->color('gray')
                            ->size(TextSize::Small)
                            ->searchable(),
                    ])->space(1),
                    TextColumn::make('organization_roles')
                        ->label('Papéis')
                        ->badge()
                        ->color('primary')
                        ->state(fn (User $record): array => Role::query()
                            ->where('organization_id', $this->getOwnerRecord()->getKey())
                            ->whereHas('users', fn ($query) => $query->whereKey($record->getKey()))
                            ->pluck('name')
                            ->all())
                        ->placeholder('Sem papel')
                        ->visibleFrom('md'),
                    IconColumn::make('is_active')
                        ->label('Vínculo ativo')
                        ->boolean()
                        ->tooltip(fn (bool $state): string => $state ? 'Vínculo ativo' : 'Vínculo inativo')
                        ->grow(false),
                ])->from('md'),
            ])
            ->headerActions([
                InviteUserAction::make(function (): Organization {
                    /** @var Organization */
                    return $this->getOwnerRecord();
                }),
                AttachAction::make()
                    ->label('Vincular usuário')
                    ->after(function (array $data): void {
                        /** @var Organization $organization */
                        $organization = $this->getOwnerRecord();

                        app(AssignMemberRoles::class)->handle($organization, User::query()->findOrFail($data['recordId']));
                    })
                    ->recordSelectSearchColumns(['name', 'email'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_active')
                            ->label('Vínculo ativo')
                            ->default(true),
                    ]),
            ])
            ->recordActions([
                AssignRolesAction::make(function (): Organization {
                    /** @var Organization */
                    return $this->getOwnerRecord();
                }),
                Action::make('toggleMembership')
                    ->label(fn (User $record): string => $record->getAttribute('is_active') ? 'Desativar vínculo' : 'Ativar vínculo')
                    ->icon(fn (User $record): Heroicon => $record->getAttribute('is_active') ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->getAttribute('is_active') ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        /** @var Organization $organization */
                        $organization = $this->getOwnerRecord();

                        $organization->users()->updateExistingPivot($record->getKey(), [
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
