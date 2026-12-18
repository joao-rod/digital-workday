<?php

namespace App\Support\Tenancy;

use App\Exceptions\OrganizationContextException;
use App\Models\Organization;
use Closure;

class CurrentOrganization
{
    private ?Organization $organization = null;

    public function set(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function get(): ?Organization
    {
        return $this->organization;
    }

    public function getOrFail(): Organization
    {
        return $this->organization ?? throw new OrganizationContextException('No current organization.');
    }

    public function id(): ?int
    {
        return $this->organization?->getKey();
    }

    public function has(): bool
    {
        return $this->organization !== null;
    }

    public function forget(): void
    {
        $this->organization = null;
    }

    /**
     * For jobs and console commands. Restores the previous context even if
     * the callback throws.
     *
     * @template TReturn
     *
     * @param  Closure(Organization): TReturn  $callback
     * @return TReturn
     */
    public function run(Organization $organization, Closure $callback): mixed
    {
        $previous = $this->organization;
        $this->organization = $organization;

        try {
            return $callback($organization);
        } finally {
            $this->organization = $previous;
        }
    }
}
