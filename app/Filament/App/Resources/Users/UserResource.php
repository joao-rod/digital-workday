<?php

namespace App\Filament\App\Resources\Users;

use App\Filament\App\Resources\Users\Pages\ListUsers;
use App\Filament\App\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Members of the current organization. Users are global accounts, so there is
 * no edit page here: the organization only manages the membership.
 *
 * Filament's automatic tenant scoping is off on purpose: it registers a global
 * scope on the User model itself, which would hide accounts from other
 * organizations everywhere during app panel requests (e.g. the email lookup
 * when linking an existing account). The query is scoped explicitly below.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $pluralModelLabel = 'usuários';

    protected static ?int $navigationSort = 1;

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        /** @var Builder<User> $query */
        $query = parent::getEloquentQuery();

        $organizationId = Filament::getTenant()?->getKey();

        return $query
            ->whereHas('organizations', fn (Builder $query) => $query->whereKey($organizationId))
            ->select('users.*')
            ->addSelect(['membership_is_active' => DB::table('organization_user')
                ->select('is_active')
                ->whereColumn('organization_user.user_id', 'users.id')
                ->where('organization_user.organization_id', $organizationId)
                ->limit(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
        ];
    }
}
