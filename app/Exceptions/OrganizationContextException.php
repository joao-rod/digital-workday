<?php

namespace App\Exceptions;

use RuntimeException;

class OrganizationContextException extends RuntimeException
{
    public static function missingOnQuery(string $model): self
    {
        return new self(
            "No current organization while querying [{$model}]. "
            .'Use CurrentOrganization::run() or, explicitly, withoutOrganizationScope().'
        );
    }

    public static function missingOnCreate(string $model): self
    {
        return new self("No current organization while creating [{$model}] without an organization_id.");
    }

    public static function mismatch(string $model): self
    {
        return new self("The organization_id of [{$model}] does not match the current organization.");
    }
}
