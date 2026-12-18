<?php

namespace Database\Factories;

use App\Enums\DefaultRole;
use App\Enums\OrganizationStatus;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'legal_name' => $name.' Ltda.',
            'document' => fake()->numerify('##############'),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'status' => OrganizationStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => OrganizationStatus::Suspended]);
    }

    public function inactive(): static
    {
        return $this->state(['status' => OrganizationStatus::Inactive]);
    }

    /**
     * @param  iterable<User>|User  $users
     */
    public function withMembers(iterable|User $users, bool $isActive = true, ?DefaultRole $role = null): static
    {
        $users = $users instanceof User ? [$users] : $users;

        return $this->afterCreating(function (Organization $organization) use ($users, $isActive, $role): void {
            foreach ($users as $user) {
                $organization->users()->attach($user, ['is_active' => $isActive]);

                if ($role !== null) {
                    app(CurrentOrganization::class)->run($organization, fn () => $user->unsetRelation('roles')->assignRole(
                        $organization->defaultRole($role),
                    ));
                }
            }
        });
    }
}
