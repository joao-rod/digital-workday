<?php

use App\Actions\Users\AddMemberToOrganization;
use App\Enums\DefaultRole;
use App\Filament\Admin\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Admin\Resources\Organizations\RelationManagers\UsersRelationManager;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\RelationManagers\OrganizationsRelationManager;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function rolesIn(Organization $organization, User $user): array
{
    return app(CurrentOrganization::class)->run($organization, fn () => $user->unsetRelation('roles')->getRoleNames()->all());
}

beforeEach(fn () => Notification::fake());

it('convida o primeiro membro como administrador e os seguintes como colaboradores', function () {
    $org = Organization::factory()->create();
    $add = app(AddMemberToOrganization::class);

    ['user' => $first] = $add->handle($org, 'Primeira', 'primeira@exemplo.com');
    ['user' => $second] = $add->handle($org, 'Segundo', 'segundo@exemplo.com');

    expect(rolesIn($org, $first))->toBe(['Administrador'])
        ->and(rolesIn($org, $second))->toBe(['Colaborador']);
});

it('respeita o papel escolhido mesmo para o primeiro membro', function () {
    $org = Organization::factory()->create();

    ['user' => $user] = app(AddMemberToOrganization::class)
        ->handle($org, 'Gestora', 'gestora@exemplo.com', [$org->defaultRole(DefaultRole::Manager)->id]);

    expect(rolesIn($org, $user))->toBe(['Gestor']);
});

it('dá administrador ao próximo membro de organização sem administrador ativo', function () {
    $formerAdmin = User::factory()->create();
    $org = Organization::factory()->withMembers($formerAdmin, isActive: false, role: DefaultRole::Admin)->create();

    ['user' => $user] = app(AddMemberToOrganization::class)->handle($org, 'Nova', 'nova@exemplo.com');

    expect(rolesIn($org, $user))->toBe(['Administrador']);
});

describe('no painel admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->platformAdmin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    });

    it('aplica a regra ao vincular usuário pela organização', function () {
        $org = Organization::factory()->create();
        [$first, $second] = User::factory()->count(2)->create();

        foreach ([$first, $second] as $user) {
            Livewire::test(UsersRelationManager::class, ['ownerRecord' => $org, 'pageClass' => EditOrganization::class])
                ->callAction(TestAction::make('attach')->table(), ['recordId' => $user->id, 'is_active' => true]);
        }

        expect(rolesIn($org, $first))->toBe(['Administrador'])
            ->and(rolesIn($org, $second))->toBe(['Colaborador']);
    });

    it('aplica a regra ao vincular organização pelo usuário', function () {
        $org = Organization::factory()->create();
        $user = User::factory()->create();

        Livewire::test(OrganizationsRelationManager::class, ['ownerRecord' => $user, 'pageClass' => EditUser::class])
            ->callAction(TestAction::make('attach')->table(), ['recordId' => $org->id, 'is_active' => true]);

        expect(rolesIn($org, $user))->toBe(['Administrador']);
    });
});
