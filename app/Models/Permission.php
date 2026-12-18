<?php

namespace App\Models;

use App\Enums\Permission as PermissionKey;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    public function label(): string
    {
        return PermissionKey::tryFrom($this->name)?->getLabel() ?? $this->name;
    }
}
