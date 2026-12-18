<?php

namespace App\Models;

use App\Enums\DefaultRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Roles always belong to an organization (spatie teams on `organization_id`).
 *
 * @property ?DefaultRole $key
 */
class Role extends SpatieRole
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => DefaultRole::class,
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function isDefault(): bool
    {
        return $this->key !== null;
    }

    public function isLocked(): bool
    {
        return $this->key?->isLocked() ?? false;
    }
}
