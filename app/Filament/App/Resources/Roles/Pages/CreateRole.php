<?php

namespace App\Filament\App\Resources\Roles\Pages;

use App\Actions\Authorization\SyncPermissions;
use App\Filament\Actions\RoleFields;
use App\Filament\App\Resources\Roles\RoleResource;
use App\Models\Role;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $role = Role::query()->create([
            'name' => $data['name'],
            'guard_name' => SyncPermissions::GUARD,
            'organization_id' => Filament::getTenant()?->getKey(),
        ]);

        $role->syncPermissions(RoleFields::permissionsFrom($data));

        return $role;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
