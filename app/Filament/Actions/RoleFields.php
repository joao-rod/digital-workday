<?php

namespace App\Filament\Actions;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\Role;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

/**
 * Form pieces shared by the role and the role-assignment screens.
 */
class RoleFields
{
    public static function roles(Organization $organization, string $name = 'roles'): CheckboxList
    {
        return CheckboxList::make($name)
            ->label('Papéis')
            ->options(fn (): array => Role::query()
                ->where('organization_id', $organization->getKey())
                ->orderByRaw('`key` is null')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->columns(2);
    }

    /**
     * One checkbox list per permission group; read them back with permissionsFrom().
     *
     * @return list<Section>
     */
    public static function permissionSections(string $description = ''): array
    {
        $sections = [];

        foreach (Permission::groupedOptions() as $group => $options) {
            $sections[] = Section::make($group)
                ->description($description ?: null)
                ->compact()
                ->schema([
                    CheckboxList::make(self::groupField($group))
                        ->hiddenLabel()
                        ->options($options)
                        ->bulkToggleable()
                        ->columns(['default' => 1, 'md' => 2]),
                ]);
        }

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function permissionsFrom(array $data): array
    {
        $names = [];

        foreach (array_keys(Permission::groupedOptions()) as $group) {
            $names = [...$names, ...($data[self::groupField($group)] ?? [])];
        }

        return array_values(array_intersect($names, Permission::values()));
    }

    /**
     * @param  iterable<string>  $names
     * @return array<string, list<string>>
     */
    public static function fillPermissions(iterable $names): array
    {
        $names = collect($names)->all();
        $state = [];

        foreach (Permission::groupedOptions() as $group => $options) {
            $state[self::groupField($group)] = array_values(array_intersect(array_keys($options), $names));
        }

        return $state;
    }

    private static function groupField(string $group): string
    {
        return 'permissions_'.Str::slug($group, '_');
    }
}
