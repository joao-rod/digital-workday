<?php

use App\Enums\DefaultRole;
use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Models\Organization;
use App\Models\User;
use Livewire\Livewire;

dataset('matriz', [
    'administrador' => [DefaultRole::Admin, 200, 200, 200],
    'gestor' => [DefaultRole::Manager, 200, 200, 404],
    'operador' => [DefaultRole::Operator, 403, 403, 404],
    'colaborador' => [DefaultRole::Employee, 403, 403, 404],
]);

it('libera para cada papel padrão só o que a matriz permite', function (DefaultRole $role, int $users, int $roles, int $settings) {
    $user = User::factory()->create();
    $org = Organization::factory()->withMembers($user, role: $role)->create();

    $this->actingAs($user);
    $this->get("/app/{$org->slug}/users")->assertStatus($users);
    $this->get("/app/{$org->slug}/roles")->assertStatus($roles);
    $this->get("/app/{$org->slug}/configuracoes")->assertStatus($settings);
})->with('matriz');

it('mostra o convite só a quem pode convidar', function (DefaultRole $role, bool $canInvite) {
    $user = User::factory()->create();
    $org = Organization::factory()->withMembers($user, role: $role)->create();
    actingInOrganization($user, $org);

    $component = Livewire::test(ListUsers::class);

    $canInvite ? $component->assertActionVisible('invite') : $component->assertActionHidden('invite');
})->with([
    'administrador' => [DefaultRole::Admin, true],
    'gestor' => [DefaultRole::Manager, false],
]);

it('aplica papéis diferentes ao mesmo usuário em cada organização', function () {
    $user = User::factory()->create();
    $asAdmin = Organization::factory()->withMembers($user, role: DefaultRole::Admin)->create();
    $asEmployee = Organization::factory()->withMembers($user, role: DefaultRole::Employee)->create();

    $this->actingAs($user);
    $this->get("/app/{$asAdmin->slug}/users")->assertOk();
    $this->get("/app/{$asEmployee->slug}/users")->assertForbidden();
});

it('não dá ao super administrador acesso automático no painel app', function () {
    $admin = User::factory()->platformAdmin()->create();
    $this->actingAs($admin)->get('/app')->assertForbidden();

    $org = Organization::factory()->withMembers($admin)->create();
    $this->actingAs($admin)->get("/app/{$org->slug}/users")->assertForbidden();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
});
