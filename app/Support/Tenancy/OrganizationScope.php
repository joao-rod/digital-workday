<?php

namespace App\Support\Tenancy;

use App\Exceptions\OrganizationContextException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Fails closed: without a current organization it throws instead of
 * returning every organization's rows.
 *
 * @implements Scope<Model>
 */
class OrganizationScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $organizationId = app(CurrentOrganization::class)->id()
            ?? throw OrganizationContextException::missingOnQuery($model::class);

        $builder->where($model->qualifyColumn('organization_id'), $organizationId);
    }
}
