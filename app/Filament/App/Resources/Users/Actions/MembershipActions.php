<?php

namespace App\Filament\App\Resources\Users\Actions;

use App\Actions\Users\SendInvitation;
use App\Enums\Permission;
use App\Filament\Actions\AssignRolesAction;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Act on the membership in the current organization, never on the global
 * account. Hidden on the signed-in user's own record.
 */
class MembershipActions
{
    /**
     * @return array<Action>
     */
    public static function make(): array
    {
        return [
            AssignRolesAction::make(self::organization(...)),
            self::setMembership('block', 'Bloquear', false, Heroicon::OutlinedNoSymbol, 'danger',
                'O usuário perde o acesso a esta organização. A conta continua valendo nas outras.'),
            self::setMembership('unblock', 'Desbloquear', true, Heroicon::OutlinedCheckCircle, 'success',
                'O usuário volta a acessar esta organização.'),
            Action::make('resendInvitation')
                ->label('Reenviar convite')
                ->authorize(fn (): bool => self::can(Permission::UsersInvite))
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->visible(fn (User $record): bool => $record->last_login_at === null
                    && (bool) $record->getAttribute('membership_is_active')
                    && $record->isActive()
                    && ! self::isSelf($record))
                ->requiresConfirmation()
                ->modalDescription('Um novo link para definir a senha é enviado por e-mail. Links anteriores deixam de valer.')
                ->action(function (User $record): void {
                    app(SendInvitation::class)->handle($record, self::organization());

                    Notification::make()->title("Convite reenviado para {$record->email}")->success()->send();
                }),
            Action::make('detach')
                ->label('Desvincular')
                ->authorize(fn (): bool => self::can(Permission::UsersManageAccess))
                ->icon(Heroicon::OutlinedUserMinus)
                ->color('danger')
                ->hidden(fn (User $record): bool => self::isSelf($record))
                ->requiresConfirmation()
                ->modalHeading(fn (User $record): string => "Desvincular {$record->name}?")
                ->modalDescription('O usuário sai da organização. Para voltar, precisa ser convidado de novo.')
                ->action(function (User $record): void {
                    self::organization()->users()->detach($record);

                    Notification::make()->title("{$record->name} foi desvinculado")->success()->send();
                }),
        ];
    }

    private static function setMembership(string $name, string $label, bool $active, Heroicon $icon, string $color, string $description): Action
    {
        return Action::make($name)
            ->label($label)
            ->authorize(fn (): bool => self::can(Permission::UsersManageAccess))
            ->icon($icon)
            ->color($color)
            ->visible(fn (User $record): bool => (bool) $record->getAttribute('membership_is_active') !== $active && ! self::isSelf($record))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record): string => "{$label} {$record->name}?")
            ->modalDescription($description)
            ->action(function (User $record) use ($active, $label): void {
                self::organization()->users()->updateExistingPivot($record->getKey(), ['is_active' => $active]);

                Notification::make()->title("{$record->name}: {$label}")->success()->send();
            });
    }

    private static function organization(): Organization
    {
        /** @var Organization */
        return Filament::getTenant();
    }

    private static function can(Permission $permission): bool
    {
        return Auth::user()?->can($permission->value) ?? false;
    }

    private static function isSelf(User $record): bool
    {
        return $record->is(Auth::user());
    }
}
