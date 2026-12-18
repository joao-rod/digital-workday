<?php

use App\Actions\Users\SendInvitation;
use App\Filament\App\Pages\Auth\AcceptInvitation;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\UserInvitation;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->unverified()->create();
    $this->organization = Organization::factory()->withMembers($this->user)->create(['name' => 'Acme']);
    Filament::setCurrentPanel(Filament::getPanel('app'));
});

it('envia o convite com o link para definir a senha', function () {
    Notification::fake();

    app(SendInvitation::class)->handle($this->user, $this->organization);

    Notification::assertSentTo($this->user, UserInvitation::class, function (UserInvitation $notification) {
        $mail = $notification->toMail($this->user);

        return str_contains($notification->url, '/app/invitation?')
            && str_contains($mail->subject, 'Acme')
            && in_array('O link vale por 72 horas. Depois disso, peça um novo convite ao administrador.', $mail->outroLines, true)
            && $mail->actionUrl === $notification->url;
    });
});

it('abre a página do convite', function () {
    $token = Password::broker(SendInvitation::BROKER)->createToken($this->user);

    $this->get("/app/invitation?token={$token}&email={$this->user->email}")
        ->assertOk()
        ->assertSee('Defina sua senha');
});

it('define a senha e confirma o e-mail pelo convite', function () {
    $token = Password::broker(SendInvitation::BROKER)->createToken($this->user);

    Livewire::test(AcceptInvitation::class, ['token' => $token, 'email' => $this->user->email])
        ->fillForm(['password' => 'Nova-senha-123', 'passwordConfirmation' => 'Nova-senha-123'])
        ->call('resetPassword')
        ->assertHasNoFormErrors();

    $user = $this->user->fresh();
    expect(Hash::check('Nova-senha-123', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

it('recusa convite com token inválido', function () {
    $original = $this->user->password;

    Livewire::test(AcceptInvitation::class, ['token' => 'invalido', 'email' => $this->user->email])
        ->fillForm(['password' => 'Nova-senha-123', 'passwordConfirmation' => 'Nova-senha-123'])
        ->call('resetPassword');

    expect($this->user->fresh()->password)->toBe($original);
});

it('convite vale por mais tempo que a recuperação de senha', function () {
    expect(config('auth.passwords.invitations.expire'))->toBeGreaterThan(config('auth.passwords.users.expire'));
});
