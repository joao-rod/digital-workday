<?php

use App\Enums\DefaultRole;
use App\Enums\OrganizationStatus;
use App\Filament\Admin\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Admin\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Admin\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Admin\Resources\Organizations\RelationManagers\UsersRelationManager;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\UserInvitation;
use App\Support\Tenancy\CurrentOrganization;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->platformAdmin()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lista as organizações e filtra por situação', function () {
    $active = Organization::factory()->create();
    $suspended = Organization::factory()->suspended()->create();

    Livewire::test(ListOrganizations::class)
        ->assertCanSeeTableRecords([$active, $suspended])
        ->filterTable('status', OrganizationStatus::Suspended->value)
        ->assertCanSeeTableRecords([$suspended])
        ->assertCanNotSeeTableRecords([$active]);
});

it('cria uma organização gerando o slug e guardando o CNPJ só com dígitos', function () {
    Livewire::test(CreateOrganization::class)
        ->fillForm([
            'name' => 'Padaria Pão Quente',
            'document' => '12.345.678/0001-90',
        ])
        ->assertSchemaStateSet(['slug' => 'padaria-pao-quente'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Organization::sole())
        ->slug->toBe('padaria-pao-quente')
        ->document->toBe('12345678000190')
        ->status->toBe(OrganizationStatus::Active)
        ->timezone->toBe('America/Sao_Paulo');
});

it('rejeita slug reservado, repetido ou com formato inválido', function (string $slug) {
    Organization::factory()->create(['slug' => 'existente']);

    Livewire::test(CreateOrganization::class)
        ->fillForm(['name' => 'Qualquer', 'slug' => $slug])
        ->call('create')
        ->assertHasFormErrors(['slug']);
})->with(['login', 'existente', 'Com Espaço', 'acentuação']);

it('suspende e reativa uma organização com confirmação', function () {
    $org = Organization::factory()->create();

    Livewire::test(ListOrganizations::class)
        ->callAction(TestAction::make('suspend')->table($org));
    expect($org->fresh()->status)->toBe(OrganizationStatus::Suspended);

    Livewire::test(ListOrganizations::class)
        ->callAction(TestAction::make('activate')->table($org));
    expect($org->fresh()->status)->toBe(OrganizationStatus::Active);
});

it('não oferece exclusão de organização', function () {
    $org = Organization::factory()->create();

    Livewire::test(EditOrganization::class, ['record' => $org->getRouteKey()])
        ->assertActionDoesNotExist(DeleteAction::class)
        ->assertActionVisible('inactivate')
        ->assertActionHidden('activate');
});

it('vincula um usuário à organização', function () {
    $org = Organization::factory()->create();
    $user = User::factory()->create();

    Livewire::test(UsersRelationManager::class, ['ownerRecord' => $org, 'pageClass' => EditOrganization::class])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $user->id, 'is_active' => true])
        ->assertHasNoFormErrors();

    expect($org->activeUsers()->pluck('users.id')->all())->toBe([$user->id]);
});

it('convida um usuário novo pela organização no admin', function () {
    Notification::fake();
    $org = Organization::factory()->create();

    Livewire::test(UsersRelationManager::class, ['ownerRecord' => $org, 'pageClass' => EditOrganization::class])
        ->callAction(TestAction::make('invite')->table(), ['name' => 'Carlos', 'email' => 'carlos@exemplo.com'])
        ->assertHasNoFormErrors();

    $carlos = User::query()->where('email', 'carlos@exemplo.com')->sole();
    expect($org->activeUsers()->whereKey($carlos->id)->exists())->toBeTrue();
    Notification::assertSentTo($carlos, UserInvitation::class);
});

it('atribui papéis a um membro pela organização no admin', function () {
    $org = Organization::factory()->create();
    $member = User::factory()->create();
    $org->users()->attach($member);

    Livewire::test(UsersRelationManager::class, ['ownerRecord' => $org, 'pageClass' => EditOrganization::class])
        ->callAction(TestAction::make('assignRoles')->table($member), ['roles' => [$org->defaultRole(DefaultRole::Admin)->id]])
        ->assertHasNoFormErrors();

    app(CurrentOrganization::class)->run($org, fn () => expect($member->unsetRelation('roles')->hasRole('Administrador'))->toBeTrue());
});

it('bloqueia o recurso para quem não é super administrador', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/organizations')
        ->assertForbidden();
});
