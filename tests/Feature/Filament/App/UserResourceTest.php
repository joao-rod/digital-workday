<?php

use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\UserInvitation;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->organization = Organization::factory()->withMembers($this->admin)->create();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($this->organization);
    Filament::bootCurrentPanel();
});

it('lista só os membros da organização atual', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member);
    $stranger = User::factory()->create();
    Organization::factory()->withMembers($stranger)->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->admin, $member])
        ->assertCanNotSeeTableRecords([$stranger]);
});

it('convida um e-mail novo criando a conta e o vínculo', function () {
    Notification::fake();

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Maria Souza', 'email' => 'Maria@Exemplo.com'])
        ->assertHasNoFormErrors();

    $maria = User::query()->where('email', 'maria@exemplo.com')->sole();
    expect($this->organization->activeUsers()->whereKey($maria->id)->exists())->toBeTrue();
    Notification::assertSentTo($maria, UserInvitation::class);
});

it('vincula um e-mail que já tem conta sem enviar convite', function () {
    Notification::fake();
    $existing = User::factory()->create();

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Ignorado', 'email' => $existing->email])
        ->assertHasNoFormErrors();

    expect($this->organization->users()->whereKey($existing->id)->exists())->toBeTrue()
        ->and($existing->fresh()->name)->not->toBe('Ignorado');
    Notification::assertNothingSent();
});

it('vincula conta que já pertence a outra organização', function () {
    $fromOther = User::factory()->create();
    Organization::factory()->withMembers($fromOther)->create();

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => $fromOther->name, 'email' => $fromOther->email])
        ->assertHasNoFormErrors();

    expect($this->organization->users()->whereKey($fromOther->id)->exists())->toBeTrue()
        ->and($fromOther->organizations()->count())->toBe(2);
});

it('recusa vincular quem já é membro', function () {
    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Eu', 'email' => $this->admin->email])
        ->assertHasFormErrors(['email']);
});

it('bloqueia e desbloqueia o vínculo sem mexer na conta', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member);

    Livewire::test(ListUsers::class)->callAction(TestAction::make('block')->table($member));
    expect($member->getTenants(Filament::getPanel('app')))->toBeEmpty()
        ->and($member->fresh()->isActive())->toBeTrue();

    Livewire::test(ListUsers::class)->callAction(TestAction::make('unblock')->table($member));
    expect($member->getTenants(Filament::getPanel('app'))->modelKeys())->toBe([$this->organization->id]);
});

it('desvincula um membro', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member);

    Livewire::test(ListUsers::class)->callAction(TestAction::make('detach')->table($member));

    expect($this->organization->users()->whereKey($member->id)->exists())->toBeFalse()
        ->and(User::find($member->id))->not->toBeNull();
});

it('mostra o botão Convidar usuário na lista', function () {
    Livewire::test(ListUsers::class)
        ->assertActionVisible('invite')
        ->assertSee('Convidar usuário');
});

it('não oferece ações sobre o próprio usuário', function () {
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('block')->table($this->admin))
        ->assertActionHidden(TestAction::make('detach')->table($this->admin));
});

it('reenvia o convite para quem nunca acessou', function () {
    Notification::fake();
    $pending = User::factory()->create(['last_login_at' => null]);
    $this->organization->users()->attach($pending);

    Livewire::test(ListUsers::class)->callAction(TestAction::make('resendInvitation')->table($pending));

    Notification::assertSentTo($pending, UserInvitation::class);
});

it('não deixa abrir a lista de usuários de outra organização pela URL', function () {
    $other = Organization::factory()->create();

    $this->get("/app/{$other->slug}/users")->assertNotFound();
});
