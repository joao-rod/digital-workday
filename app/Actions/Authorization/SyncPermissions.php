<?php

namespace App\Actions\Authorization;

use App\Enums\Permission as PermissionKey;
use App\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SyncPermissions
{
    public const string GUARD = 'web';

    /**
     * Creates the catalog permissions that don't exist yet.
     *
     * @return list<string> names created in this run
     */
    public function handle(): array
    {
        $existing = Permission::query()->where('guard_name', self::GUARD)->pluck('name')->all();
        $missing = array_values(array_diff(PermissionKey::values(), $existing));

        foreach ($missing as $name) {
            Permission::query()->create(['name' => $name, 'guard_name' => self::GUARD]);
        }

        if ($missing !== []) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $missing;
    }
}
