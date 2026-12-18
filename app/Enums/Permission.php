<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Single source of the permission catalog (`<resource>.<action>`). Run
 * `php artisan permissions:sync` after adding a case.
 */
enum Permission: string implements HasLabel
{
    case OrganizationSettingsUpdate = 'organization_settings.update';

    case UsersViewAny = 'users.view_any';
    case UsersInvite = 'users.invite';
    case UsersManageAccess = 'users.manage_access';
    case UsersAssignRoles = 'users.assign_roles';

    case RolesViewAny = 'roles.view_any';
    case RolesManage = 'roles.manage';

    public function getLabel(): string
    {
        return match ($this) {
            self::OrganizationSettingsUpdate => 'Editar configurações gerais',
            self::UsersViewAny => 'Ver usuários',
            self::UsersInvite => 'Convidar usuários',
            self::UsersManageAccess => 'Bloquear, desbloquear e desvincular usuários',
            self::UsersAssignRoles => 'Atribuir papéis e permissões a usuários',
            self::RolesViewAny => 'Ver papéis',
            self::RolesManage => 'Criar, editar e excluir papéis',
        };
    }

    public function getGroup(): string
    {
        return match ($this) {
            self::OrganizationSettingsUpdate => 'Configurações',
            self::UsersViewAny, self::UsersInvite, self::UsersManageAccess, self::UsersAssignRoles => 'Usuários',
            self::RolesViewAny, self::RolesManage => 'Papéis',
        };
    }

    /**
     * @return array<string, array<string, string>> group => [value => label]
     */
    public static function groupedOptions(): array
    {
        $groups = [];

        foreach (self::cases() as $case) {
            $groups[$case->getGroup()][$case->value] = $case->getLabel();
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
