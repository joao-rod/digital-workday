<?php

namespace App\Filament\Actions;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Roles and direct permissions of a member, within one organization. Shared
 * by the app panel (current organization) and the admin panel.
 */
class AssignRolesAction
{
    /**
     * @param  Closure(): Organization  $organization
     */
    public static function make(Closure $organization): Action
    {
        return Action::make('assignRoles')
            ->label('Papéis e permissões')
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->authorize(fn (): bool => Auth::user()?->can(Permission::UsersAssignRoles->value) ?? false)
            ->hidden(fn (User $record): bool => $record->is(Auth::user()))
            ->modalHeading(fn (User $record): string => "Papéis e permissões de {$record->name}")
            ->modalWidth('2xl')
            ->fillForm(fn (User $record): array => app(CurrentOrganization::class)->run($organization(), fn (): array => [
                'roles' => $record->unsetRelation('roles')->roles()->pluck('roles.id')->all(),
                ...RoleFields::fillPermissions($record->unsetRelation('permissions')->getDirectPermissions()->pluck('name')),
            ]))
            ->schema(fn (): array => [
                RoleFields::roles($organization()),
                Section::make('Permissões diretas')
                    ->description('Somam-se às dos papéis. Prefira papéis; use permissões diretas para exceções.')
                    ->collapsible()
                    ->collapsed()
                    ->schema(RoleFields::permissionSections()),
            ])
            ->action(function (User $record, array $data) use ($organization): void {
                app(CurrentOrganization::class)->run($organization(), function () use ($record, $data): void {
                    $record->unsetRelation('roles')->syncRoles(array_map('intval', $data['roles'] ?? []));
                    $record->unsetRelation('permissions')->syncPermissions(RoleFields::permissionsFrom($data));
                });

                Notification::make()->title("Papéis de {$record->name} atualizados")->success()->send();
            });
    }
}
