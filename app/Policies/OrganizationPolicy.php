<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;

/**
 * Only the settings of the current organization can be edited from the app
 * panel. Managing organizations is admin panel only (Gate::before).
 */
class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Organization $organization): bool
    {
        return $organization->is(app(CurrentOrganization::class)->get())
            && $user->can(Permission::OrganizationSettingsUpdate->value);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return false;
    }
}
