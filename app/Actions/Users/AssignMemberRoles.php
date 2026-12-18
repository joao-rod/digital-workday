<?php

namespace App\Actions\Users;

use App\Enums\DefaultRole;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;

class AssignMemberRoles
{
    public function __construct(private readonly CurrentOrganization $currentOrganization) {}

    /**
     * @param  list<int>|null  $roleIds  null applies the default role
     */
    public function handle(Organization $organization, User $user, ?array $roleIds = null): void
    {
        $this->currentOrganization->run($organization, function () use ($organization, $user, $roleIds): void {
            $user->unsetRelation('roles')->syncRoles($roleIds ?? [$this->defaultRole($organization, $user)->getKey()]);
        });
    }

    /**
     * Administrator while the organization has no other active administrator,
     * so a new organization is never left without one; employee otherwise.
     */
    public function defaultRole(Organization $organization, User $user): Role
    {
        $admin = $organization->defaultRole(DefaultRole::Admin);

        $hasAdmin = $admin->users()
            ->whereKeyNot($user->getKey())
            ->whereHas('memberships', fn ($query) => $query->whereKey($organization->getKey()))
            ->exists();

        return $hasAdmin ? $organization->defaultRole(DefaultRole::Employee) : $admin;
    }
}
