<?php

namespace App\Support\Tenancy;

use App\Exceptions\OrganizationContextException;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fills `organization_id` from the current organization on create and refuses
 * to create rows for a different one.
 *
 * @mixin Model
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope(new OrganizationScope);

        static::creating(function (Model $model): void {
            $current = app(CurrentOrganization::class)->id();
            $assigned = $model->getAttribute('organization_id');

            if ($assigned === null) {
                $model->setAttribute('organization_id', $current ?? throw OrganizationContextException::missingOnCreate($model::class));

                return;
            }

            if ($current !== null && (int) $assigned !== $current) {
                throw OrganizationContextException::mismatch($model::class);
            }
        });
    }

    /**
     * Platform-level code only (admin panel, global jobs).
     *
     * @return Builder<static>
     */
    public static function withoutOrganizationScope(): Builder
    {
        return static::query()->withoutGlobalScope(OrganizationScope::class);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
