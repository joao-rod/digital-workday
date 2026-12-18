<?php

namespace App\Actions\Users;

use App\Models\Organization;
use App\Models\User;
use App\Notifications\UserInvitation;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Password;

class SendInvitation
{
    public const string BROKER = 'invitations';

    public function handle(User $user, Organization $organization): void
    {
        $token = Password::broker(self::BROKER)->createToken($user);

        $url = route(Filament::getPanel('app')->generateRouteName('auth.invitation'), [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);

        $expiresInHours = intdiv((int) config('auth.passwords.'.self::BROKER.'.expire'), 60);

        $user->notify(new UserInvitation($organization, $url, $expiresInHours));
    }
}
