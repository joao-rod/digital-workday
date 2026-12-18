<?php

namespace App\Filament\App\Resources\Roles;

use App\Filament\App\Resources\Roles\Pages\CreateRole;
use App\Filament\App\Resources\Roles\Pages\EditRole;
use App\Filament\App\Resources\Roles\Pages\ListRoles;
use App\Filament\App\Resources\Roles\Schemas\RoleForm;
use App\Filament\App\Resources\Roles\Tables\RolesTable;
use App\Models\Role;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Not scoped through Filament's tenancy: its global scope on Role would also
 * filter spatie's own role queries (and the permission cache it builds).
 */
class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'papel';

    protected static ?string $pluralModelLabel = 'papéis';

    protected static ?int $navigationSort = 2;

    /**
     * @return Builder<Role>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<Role> $query */
        $query = parent::getEloquentQuery();

        return $query->where('organization_id', Filament::getTenant()?->getKey());
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
