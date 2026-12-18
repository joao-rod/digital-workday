<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Accounts are global: organizations only list their members and manage the
 * membership (invite, block, roles). Creating and editing accounts belongs to
 * the admin panel, where Gate::before lets platform admins through.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::UsersViewAny->value);
    }

    public function view(User $user, User $model): bool
    {
        return $user->can(Permission::UsersViewAny->value);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, User $model): bool
    {
        return false;
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
