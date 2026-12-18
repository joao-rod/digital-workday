<?php

namespace App\Console\Commands;

use App\Actions\Authorization\ProvisionOrganizationRoles;
use App\Actions\Authorization\SyncPermissions;
use App\Models\Organization;
use Illuminate\Console\Command;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Cria as permissões do catálogo e os papéis padrão que faltam em cada organização';

    public function handle(SyncPermissions $sync, ProvisionOrganizationRoles $provision): int
    {
        $created = $sync->handle();

        $this->components->info($created === []
            ? 'Nenhuma permissão nova.'
            : 'Permissões criadas: '.implode(', ', $created));

        Organization::query()->each(function (Organization $organization) use ($provision, $created): void {
            $provision->handle($organization, $created);
            $this->components->twoColumnDetail($organization->name, 'papéis padrão ok');
        });

        return self::SUCCESS;
    }
}
