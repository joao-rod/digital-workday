<?php

namespace App\Actions\Authorization;

use App\Enums\DefaultRole;
use App\Enums\Permission as PermissionKey;
use App\Models\Organization;
use App\Models\Role;

class ProvisionOrganizationRoles
{
    public function __construct(private readonly SyncPermissions $syncPermissions) {}

    /**
     * Idempotent: missing default roles are created with their default
     * permissions; existing ones only receive `$newPermissions` that belong to
     * their defaults, so customizations made by the organization are kept.
     *
     * @param  list<string>  $newPermissions
     */
    public function handle(Organization $organization, array $newPermissions = []): void
    {
        $this->syncPermissions->handle();

        foreach (DefaultRole::cases() as $default) {
            $role = Role::query()->firstOrCreate(
                ['organization_id' => $organization->getKey(), 'key' => $default, 'guard_name' => SyncPermissions::GUARD],
                ['name' => $default->getLabel()],
            );

            $defaults = array_map(fn (PermissionKey $permission): string => $permission->value, $default->permissions());

            if ($role->wasRecentlyCreated || $default->isLocked()) {
                $role->syncPermissions($defaults);

                continue;
            }

            $toGrant = array_values(array_intersect($newPermissions, $defaults));

            if ($toGrant !== []) {
                $role->givePermissionTo($toGrant);
            }
        }
    }
}
