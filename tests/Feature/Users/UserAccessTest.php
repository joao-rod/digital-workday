<?php

use App\Actions\Users\ChangeUserStatus;
use App\Enums\UserStatus;
use App\Models\Organization;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function memberOfActiveOrganization(UserStatus $status = UserStatus::Active): User
{
    $user = User::factory()->create(['status' => $status]);
    Organization::factory()->withMembers($user)->create();

    return $user;
}

it('impede o login de usuário bloqueado ou inativo', function (UserStatus $status) {
    $user = memberOfActiveOrganization($status);
    Filament::setCurrentPanel(Filament::getPanel('app'));

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
})->with([UserStatus::Blocked, UserStatus::Inactive]);

it('registra o último acesso no login', function () {
    $user = memberOfActiveOrganization();
    Filament::setCurrentPanel(Filament::getPanel('app'));

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('tira o acesso de quem é bloqueado com a sessão aberta', function () {
    $user = memberOfActiveOrganization();
    $this->actingAs($user)->get('/app')->assertRedirect();

    app(ChangeUserStatus::class)->handle($user, UserStatus::Blocked);

    $this->actingAs($user->fresh())->get('/app')->assertForbidden();
    $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
});

it('encerra as sessões e invalida o "lembrar de mim" ao bloquear', function () {
    config()->set('session.driver', 'database');
    $user = User::factory()->create(['remember_token' => 'token-antigo']);
    $other = User::factory()->create();
    foreach ([$user, $other] as $i => $owner) {
        DB::table('sessions')->insert([
            'id' => "sessao-{$i}", 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time(),
        ]);
    }

    app(ChangeUserStatus::class)->handle($user, UserStatus::Blocked);

    expect(DB::table('sessions')->pluck('user_id')->all())->toBe([$other->id])
        ->and($user->fresh()->remember_token)->not->toBe('token-antigo')
        ->and($user->fresh()->status)->toBe(UserStatus::Blocked);
});

it('não deixa definir status por mass assignment', function () {
    User::factory()->create()->update(['status' => UserStatus::Blocked]);
})->throws(MassAssignmentException::class);
