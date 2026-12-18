<?php

namespace App\Filament\Actions;

use App\Actions\Users\AddMemberToOrganization;
use App\Enums\Permission;
use App\Models\Organization;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Shared by the app panel (current organization) and the admin panel
 * (organization being edited).
 */
class InviteUserAction
{
    /**
     * @param  Closure(): Organization  $organization
     */
    public static function make(Closure $organization): Action
    {
        return Action::make('invite')
            ->label('Convidar usuário')
            ->icon(Heroicon::OutlinedEnvelope)
            ->modalHeading('Convidar usuário')
            ->modalDescription('Se o e-mail já tiver conta, o usuário é vinculado à organização. Se não, recebe por e-mail um convite para definir a senha.')
            ->modalSubmitActionLabel('Convidar')
            ->modalWidth('lg')
            ->authorize(fn (): bool => Auth::user()?->can(Permission::UsersInvite->value) ?? false)
            ->schema(fn (): array => [
                TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($organization): void {
                        if ($organization()->users()->where('email', Str::lower(trim((string) $value)))->exists()) {
                            $fail('Este usuário já está vinculado à organização.');
                        }
                    }),
                RoleFields::roles($organization())
                    ->helperText('Sem papel marcado, entra como Colaborador; ou como Administrador, se a organização ainda não tiver um.')
                    ->visible(fn (): bool => Auth::user()?->can(Permission::UsersAssignRoles->value) ?? false),
            ])
            ->action(function (array $data) use ($organization): void {
                $roleIds = array_map('intval', $data['roles'] ?? []);

                ['user' => $user, 'created' => $created] = app(AddMemberToOrganization::class)
                    ->handle($organization(), $data['name'], $data['email'], $roleIds ?: null);

                Notification::make()
                    ->title($created ? "Convite enviado para {$user->email}" : "{$user->name} já tinha conta e foi vinculado")
                    ->success()
                    ->send();
            });
    }
}
