<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::RolesViewAny->value);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->inCurrentOrganization($role) && $user->can(Permission::RolesViewAny->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::RolesManage->value);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->inCurrentOrganization($role)
            && ! $role->isLocked()
            && $user->can(Permission::RolesManage->value);
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->inCurrentOrganization($role)
            && ! $role->isDefault()
            && $user->can(Permission::RolesManage->value);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    private function inCurrentOrganization(Role $role): bool
    {
        $current = app(CurrentOrganization::class)->id();

        return $current !== null && (int) $role->getAttribute('organization_id') === $current;
    }
}
