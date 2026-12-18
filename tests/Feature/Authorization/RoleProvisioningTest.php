<?php

use App\Actions\Authorization\ProvisionOrganizationRoles;
use App\Enums\DefaultRole;
use App\Enums\Permission;
use App\Models\Organization;
use App\Models\Permission as PermissionModel;
use App\Models\Role;

function permissionsOf(Role $role): array
{
    return $role->permissions()->pluck('name')->sort()->values()->all();
}

it('cria os papéis padrão com as permissões da matriz ao criar a organização', function () {
    $org = Organization::factory()->create();

    expect($org->roles()->pluck('key')->map->value->sort()->values()->all())
        ->toBe(['admin', 'employee', 'manager', 'operator']);

    foreach (DefaultRole::cases() as $default) {
        $expected = collect($default->permissions())->map->value->sort()->values()->all();
        expect(permissionsOf($org->defaultRole($default)))->toBe($expected);
    }
});

it('mantém os papéis de cada organização separados', function () {
    $a = Organization::factory()->create();
    $b = Organization::factory()->create();

    expect($a->defaultRole(DefaultRole::Admin)->id)->not->toBe($b->defaultRole(DefaultRole::Admin)->id);
});

it('preserva customizações e só concede permissões novas aos papéis padrão', function () {
    $org = Organization::factory()->create();
    $manager = $org->defaultRole(DefaultRole::Manager);
    $manager->revokePermissionTo([Permission::UsersViewAny->value, Permission::RolesViewAny->value]);

    app(ProvisionOrganizationRoles::class)->handle($org, [Permission::UsersViewAny->value]);

    expect(permissionsOf($manager->fresh()))->toBe([Permission::UsersViewAny->value]);
});

it('mantém o administrador sempre com todas as permissões', function () {
    $org = Organization::factory()->create();
    $admin = $org->defaultRole(DefaultRole::Admin);
    $admin->revokePermissionTo(Permission::RolesManage->value);

    app(ProvisionOrganizationRoles::class)->handle($org);

    expect(permissionsOf($admin->fresh()))->toHaveCount(count(Permission::cases()));
});

it('sincroniza o catálogo e provisiona organizações pelo comando', function () {
    $org = Organization::factory()->create();
    PermissionModel::query()->where('name', Permission::RolesManage->value)->delete();
    $org->defaultRole(DefaultRole::Operator)->delete();

    $this->artisan('permissions:sync')
        ->expectsOutputToContain('roles.manage')
        ->assertSuccessful();

    expect(PermissionModel::query()->pluck('name')->all())->toContain(Permission::RolesManage->value)
        ->and($org->roles()->where('key', DefaultRole::Operator)->exists())->toBeTrue()
        ->and(permissionsOf($org->defaultRole(DefaultRole::Admin)))->toContain(Permission::RolesManage->value);
});
