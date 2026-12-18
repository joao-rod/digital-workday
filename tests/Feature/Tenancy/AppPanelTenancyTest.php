<?php

use App\Filament\App\Pages\Tenancy\EditOrganizationSettings;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

it('redireciona /app para a organização do usuário', function () {
    $org = Organization::factory()->withMembers($this->user)->create();

    $this->actingAs($this->user)->get('/app')->assertRedirect("/app/{$org->slug}");
    $this->actingAs($this->user)->get("/app/{$org->slug}")->assertOk();
});

it('não deixa o usuário da organização A abrir a organização B pela URL', function () {
    Organization::factory()->withMembers($this->user)->create();
    $orgB = Organization::factory()->create();

    $this->actingAs($this->user)->get("/app/{$orgB->slug}")->assertNotFound();
    $this->actingAs($this->user)->get("/app/{$orgB->slug}/configuracoes")->assertNotFound();
});

it('bloqueia o painel app para quem não tem vínculo ativo', function () {
    Organization::factory()->withMembers($this->user, isActive: false)->create();

    $this->actingAs($this->user)->get('/app')->assertForbidden();
});

it('mostra a página explicativa quando a organização está suspensa', function () {
    $suspended = Organization::factory()->suspended()->withMembers($this->user)->create(['name' => 'Acme Suspensa']);
    $active = Organization::factory()->withMembers($this->user)->create(['name' => 'Outra Ativa']);

    $this->actingAs($this->user)->get("/app/{$suspended->slug}")
        ->assertForbidden()
        ->assertSee('Acme Suspensa')
        ->assertSee('suspenso temporariamente')
        ->assertSee('Outra Ativa')
        ->assertSee("/app/{$active->slug}", escape: false);
});

it('leva para a página explicativa quem só tem organização inativa', function () {
    $inactive = Organization::factory()->inactive()->withMembers($this->user)->create();

    $this->actingAs($this->user)->get('/app')->assertRedirect("/app/{$inactive->slug}");
    $this->actingAs($this->user)->get("/app/{$inactive->slug}")
        ->assertForbidden()
        ->assertSee('foi desativada');
});

it('lista no seletor só organizações ativas com vínculo ativo', function () {
    $active = Organization::factory()->withMembers($this->user)->create();
    Organization::factory()->suspended()->withMembers($this->user)->create();
    Organization::factory()->withMembers($this->user, isActive: false)->create();
    Organization::factory()->create();

    $tenants = $this->user->getTenants(Filament::getPanel('app'));

    expect($tenants->modelKeys())->toBe([$active->id]);
});

it('define a organização atual durante a requisição', function () {
    $org = Organization::factory()->withMembers($this->user)->create();

    $this->actingAs($this->user)->get("/app/{$org->slug}")->assertOk();

    expect(app(CurrentOrganization::class)->id())->toBe($org->id);
});

it('salva as configurações gerais da organização', function () {
    $org = Organization::factory()->withMembers($this->user)->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($org);

    Livewire::test(EditOrganizationSettings::class)
        ->fillForm([
            'timezone' => 'America/Manaus',
            'date_format' => 'Y-m-d',
            'time_format' => 'h:i A',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($org->fresh())
        ->timezone->toBe('America/Manaus')
        ->date_format->value->toBe('Y-m-d')
        ->time_format->value->toBe('h:i A');
});

it('rejeita fuso horário inválido', function () {
    $org = Organization::factory()->withMembers($this->user)->create();
    $this->actingAs($this->user);
    Filament::setCurrentPanel(Filament::getPanel('app'));
    Filament::setTenant($org);

    Livewire::test(EditOrganizationSettings::class)
        ->fillForm(['timezone' => 'Mars/Olympus'])
        ->call('save')
        ->assertHasFormErrors(['timezone']);
});
