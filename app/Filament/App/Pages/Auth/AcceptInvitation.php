<?php

namespace App\Filament\App\Pages\Auth;

use App\Actions\Users\SendInvitation;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Reset-password flow backed by the "invitations" broker (longer-lived tokens).
 */
class AcceptInvitation extends ResetPassword
{
    public function resetPassword(): ?PasswordResetResponse
    {
        $data = $this->form->getState();
        $hasPanelAccess = true;

        $status = Password::broker(SendInvitation::BROKER)->reset(
            [
                'email' => $this->email,
                'token' => $this->token,
                'password' => $data['password'],
            ],
            function (User $user) use ($data, &$hasPanelAccess): void {
                if (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                    $hasPanelAccess = false;

                    return;
                }

                $user->forceFill([
                    'password' => Hash::make($data['password']),
                    'remember_token' => Str::random(60),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status === Password::PASSWORD_RESET && $hasPanelAccess) {
            Notification::make()->title('Senha definida. Faça login para continuar.')->success()->send();

            return app(PasswordResetResponse::class);
        }

        Notification::make()
            ->title('Convite inválido ou expirado.')
            ->body('Peça um novo convite ao administrador da organização.')
            ->danger()
            ->send();

        return null;
    }

    public function getTitle(): string|Htmlable
    {
        return 'Aceitar convite';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Defina sua senha';
    }
}
