<?php

use App\Exceptions\OrganizationContextException;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use Tests\Fixtures\TenantNote;

beforeEach(function () {
    TenantNote::createTable();

    $this->orgA = Organization::factory()->create();
    $this->orgB = Organization::factory()->create();
    $this->current = app(CurrentOrganization::class);
});

it('lança exceção ao consultar sem organização definida', function () {
    TenantNote::query()->get();
})->throws(OrganizationContextException::class);

it('preenche organization_id com a organização atual', function () {
    $this->current->set($this->orgA);

    $note = TenantNote::create(['body' => 'nota']);

    expect($note->organization_id)->toBe($this->orgA->id);
});

it('filtra as consultas pela organização atual', function () {
    $this->current->run($this->orgA, fn () => TenantNote::create(['body' => 'de A']));
    $noteB = $this->current->run($this->orgB, fn () => TenantNote::create(['body' => 'de B']));

    $this->current->set($this->orgA);

    expect(TenantNote::pluck('body')->all())->toBe(['de A'])
        ->and(TenantNote::find($noteB->id))->toBeNull();
});

it('recusa criar registro para outra organização que não a atual', function () {
    $this->current->set($this->orgA);

    TenantNote::create(['body' => 'invasão', 'organization_id' => $this->orgB->id]);
})->throws(OrganizationContextException::class);

it('lança exceção ao criar sem contexto e sem organization_id', function () {
    TenantNote::create(['body' => 'órfã']);
})->throws(OrganizationContextException::class);

it('permite criar com organization_id explícito fora de contexto', function () {
    $note = TenantNote::create(['body' => 'plataforma', 'organization_id' => $this->orgB->id]);

    expect($note->organization_id)->toBe($this->orgB->id);
});

it('consulta todas as organizações só com o bypass explícito', function () {
    $this->current->run($this->orgA, fn () => TenantNote::create(['body' => 'de A']));
    $this->current->run($this->orgB, fn () => TenantNote::create(['body' => 'de B']));

    expect(TenantNote::withoutOrganizationScope()->count())->toBe(2);
});

it('restaura o contexto anterior depois de run(), mesmo com exceção', function () {
    $this->current->set($this->orgA);

    try {
        $this->current->run($this->orgB, fn () => throw new RuntimeException('falha'));
    } catch (RuntimeException) {
    }

    expect($this->current->id())->toBe($this->orgA->id);
});
