<?php

use App\Enums\UserStatus;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\RelationManagers\OrganizationsRelationManager;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->platformAdmin()->create();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lista todos os usuários e filtra por situação', function () {
    $active = User::factory()->create();
    $blocked = User::factory()->blocked()->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->admin, $active, $blocked])
        ->filterTable('status', UserStatus::Blocked->value)
        ->assertCanSeeTableRecords([$blocked])
        ->assertCanNotSeeTableRecords([$active]);
});

it('cria um usuário com senha', function () {
    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Ana', 'email' => 'ana@exemplo.com', 'password' => 'Senha-forte-123'])
        ->call('create')
        ->assertHasNoFormErrors();

    $ana = User::query()->where('email', 'ana@exemplo.com')->sole();
    expect(Hash::check('Senha-forte-123', $ana->password))->toBeTrue()
        ->and($ana->is_platform_admin)->toBeFalse();
});

it('mantém a senha ao editar sem informar uma nova', function () {
    $user = User::factory()->create();
    $hash = $user->password;

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['name' => 'Novo Nome', 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh())->name->toBe('Novo Nome')->password->toBe($hash);
});

it('bloqueia e desbloqueia um usuário', function () {
    $user = User::factory()->create();

    Livewire::test(ListUsers::class)->callAction(TestAction::make('block')->table($user));
    expect($user->fresh()->status)->toBe(UserStatus::Blocked);

    Livewire::test(ListUsers::class)->callAction(TestAction::make('activate')->table($user));
    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

it('promove e rebaixa super administrador', function () {
    $user = User::factory()->create();

    Livewire::test(ListUsers::class)->callAction(TestAction::make('togglePlatformAdmin')->table($user));
    expect($user->fresh()->is_platform_admin)->toBeTrue();

    Livewire::test(ListUsers::class)->callAction(TestAction::make('togglePlatformAdmin')->table($user));
    expect($user->fresh()->is_platform_admin)->toBeFalse();
});

it('não deixa o super administrador bloquear ou rebaixar a si mesmo', function () {
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('block')->table($this->admin))
        ->assertActionHidden(TestAction::make('togglePlatformAdmin')->table($this->admin));
});

it('vincula uma organização ao usuário', function () {
    $user = User::factory()->create();
    $organization = Organization::factory()->create();

    Livewire::test(OrganizationsRelationManager::class, ['ownerRecord' => $user, 'pageClass' => EditUser::class])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $organization->id, 'is_active' => true])
        ->assertHasNoFormErrors();

    expect($user->memberships()->pluck('organizations.id')->all())->toBe([$organization->id]);
});
