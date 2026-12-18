<?php

use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Filament\App\Resources\Roles\Pages\CreateRole;
use App\Filament\App\Resources\Roles\Pages\EditRole;
use App\Filament\App\Resources\Roles\Pages\ListRoles;
use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->organization = Organization::factory()->withMembers($this->admin, role: DefaultRole::Admin)->create();
    actingInOrganization($this->admin, $this->organization);
});

it('lista só os papéis da organização atual', function () {
    $other = Organization::factory()->create();

    Livewire::test(ListRoles::class)
        ->assertCanSeeTableRecords($this->organization->roles)
        ->assertCanNotSeeTableRecords($other->roles);
});

it('cria um papel personalizado com permissões', function () {
    Livewire::test(CreateRole::class)
        ->fillForm([
            'name' => 'Recepção',
            'permissions_usuarios' => [Permission::UsersViewAny->value, Permission::UsersInvite->value],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = Role::query()->where('name', 'Recepção')->sole();
    expect($role->organization_id)->toBe($this->organization->id)
        ->and($role->isDefault())->toBeFalse()
        ->and($role->permissions()->pluck('name')->sort()->values()->all())
        ->toBe([Permission::UsersInvite->value, Permission::UsersViewAny->value]);
});

it('recusa nome de papel repetido na mesma organização', function () {
    Livewire::test(CreateRole::class)
        ->fillForm(['name' => 'Gestor'])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

it('edita as permissões de um papel padrão editável', function () {
    $manager = $this->organization->defaultRole(DefaultRole::Manager);

    Livewire::test(EditRole::class, ['record' => $manager->getRouteKey()])
        ->assertSchemaStateSet(['permissions_usuarios' => [Permission::UsersViewAny->value]])
        ->fillForm(['permissions_usuarios' => [Permission::UsersViewAny->value, Permission::UsersInvite->value]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($manager->fresh()->hasPermissionTo(Permission::UsersInvite->value))->toBeTrue();
});

it('não deixa editar o papel de administrador', function () {
    $admin = $this->organization->defaultRole(DefaultRole::Admin);

    $this->get("/app/{$this->organization->slug}/roles/{$admin->id}/edit")->assertForbidden();
});

it('só exclui papéis personalizados', function () {
    $custom = Role::query()->create(['name' => 'Temporário', 'guard_name' => 'web', 'organization_id' => $this->organization->id]);
    $manager = $this->organization->defaultRole(DefaultRole::Manager);

    Livewire::test(ListRoles::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($manager))
        ->callAction(TestAction::make(DeleteAction::class)->table($custom));

    expect(Role::find($custom->id))->toBeNull();
});

it('não abre papel de outra organização pela URL', function () {
    $other = Organization::factory()->create();
    $foreign = $other->defaultRole(DefaultRole::Manager);

    $this->get("/app/{$this->organization->slug}/roles/{$foreign->id}/edit")->assertNotFound();
});

it('atribui papéis e permissões diretas a um membro só nesta organização', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member);
    $elsewhere = Organization::factory()->withMembers($member, role: DefaultRole::Employee)->create();
    $manager = $this->organization->defaultRole(DefaultRole::Manager);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('assignRoles')->table($member), [
            'roles' => [$manager->id],
            'permissions_configuracoes' => [Permission::OrganizationSettingsUpdate->value],
        ])
        ->assertHasNoFormErrors();

    $current = app(CurrentOrganization::class);
    $current->run($this->organization, function () use ($member) {
        $member->unsetRelation('roles')->unsetRelation('permissions');
        expect($member->hasRole('Gestor'))->toBeTrue()
            ->and($member->hasPermissionTo(Permission::OrganizationSettingsUpdate->value))->toBeTrue();
    });
    $current->run($elsewhere, function () use ($member) {
        $member->unsetRelation('roles')->unsetRelation('permissions');
        expect($member->getRoleNames()->all())->toBe(['Colaborador'])
            ->and($member->hasPermissionTo(Permission::OrganizationSettingsUpdate->value))->toBeFalse();
    });
});

it('convida já com papel ou, sem papel, como colaborador', function () {
    $manager = $this->organization->defaultRole(DefaultRole::Manager);

    Livewire::test(ListUsers::class)
        ->callAction('invite', ['name' => 'Com Papel', 'email' => 'com@exemplo.com', 'roles' => [$manager->id]])
        ->callAction('invite', ['name' => 'Sem Papel', 'email' => 'sem@exemplo.com', 'roles' => []]);

    $with = User::query()->where('email', 'com@exemplo.com')->sole();
    $without = User::query()->where('email', 'sem@exemplo.com')->sole();

    expect($with->unsetRelation('roles')->getRoleNames()->all())->toBe(['Gestor'])
        ->and($without->unsetRelation('roles')->getRoleNames()->all())->toBe(['Colaborador']);
});
