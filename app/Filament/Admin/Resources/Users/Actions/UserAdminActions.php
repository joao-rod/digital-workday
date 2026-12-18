<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Users\ChangeUserStatus;
use App\Enums\UserStatus;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Hidden on the signed-in user's own record, so nobody locks themselves out.
 */
class UserAdminActions
{
    /**
     * @return array<Action>
     */
    public static function make(): array
    {
        return [
            self::status('activate', 'Desbloquear', UserStatus::Active,
                'O usuário volta a poder entrar nos painéis a que tem acesso.'),
            self::status('block', 'Bloquear', UserStatus::Blocked,
                'O usuário não consegue mais entrar e as sessões abertas são encerradas.'),
            self::status('inactivate', 'Inativar', UserStatus::Inactive,
                'Para quem não usa mais a plataforma. As sessões abertas são encerradas.'),
            self::platformAdmin(),
        ];
    }

    private static function status(string $name, string $label, UserStatus $target, string $description): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($target->getIcon())
            ->color($target->getColor())
            ->visible(fn (User $record): bool => $record->status !== $target && ! self::isSelf($record))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => "{$label} {$record->name}?")
            ->modalDescription($description)
            ->action(function (User $record) use ($target): void {
                app(ChangeUserStatus::class)->handle($record, $target);

                Notification::make()->title("{$record->name}: {$target->getLabel()}")->success()->send();
            });
    }

    private static function platformAdmin(): Action
    {
        return Action::make('togglePlatformAdmin')
            ->label(fn (User $record): string => $record->is_platform_admin ? 'Remover super administrador' : 'Tornar super administrador')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->color(fn (User $record): string => $record->is_platform_admin ? 'warning' : 'primary')
            ->hidden(fn (User $record): bool => self::isSelf($record))
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => $record->is_platform_admin
                ? 'O usuário perde o acesso ao painel da plataforma.'
                : 'O usuário passa a administrar toda a plataforma, inclusive todas as organizações.')
            ->action(function (User $record): void {
                $record->forceFill(['is_platform_admin' => ! $record->is_platform_admin])->save();

                Notification::make()->title('Permissão atualizada')->success()->send();
            });
    }

    private static function isSelf(User $record): bool
    {
        return $record->is(Auth::user());
    }
}
