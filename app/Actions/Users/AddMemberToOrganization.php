<?php

namespace App\Actions\Users;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AddMemberToOrganization
{
    public function __construct(
        private readonly SendInvitation $sendInvitation,
        private readonly AssignMemberRoles $assignMemberRoles,
    ) {}

    /**
     * Links an existing account by email, or creates one and sends an
     * invitation to set the password. Without `$roleIds` the member gets the
     * default role (see AssignMemberRoles::defaultRole()).
     *
     * @param  list<int>|null  $roleIds
     * @return array{user: User, created: bool}
     */
    public function handle(Organization $organization, string $name, string $email, ?array $roleIds = null): array
    {
        $email = Str::lower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $organization->users()->whereKey($user->getKey())->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Este usuário já está vinculado à organização.',
            ]);
        }

        $created = $user === null;

        $user = DB::transaction(function () use ($user, $organization, $name, $email, $roleIds): User {
            $user ??= User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Str::password(32),
            ]);

            $organization->users()->attach($user, ['is_active' => true]);

            $this->assignMemberRoles->handle($organization, $user, $roleIds);

            return $user;
        });

        if ($created) {
            $this->sendInvitation->handle($user, $organization);
        }

        return ['user' => $user, 'created' => $created];
    }
}
