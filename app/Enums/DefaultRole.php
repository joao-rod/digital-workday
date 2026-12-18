<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Roles provisioned in every organization. The administrator role is locked:
 * it always holds every permission, so an organization can't lock itself out.
 */
enum DefaultRole: string implements HasDescription, HasLabel
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Operator = 'operator';
    case Employee = 'employee';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Manager => 'Gestor',
            self::Operator => 'Operador',
            self::Employee => 'Colaborador',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Admin => 'Acesso total à organização.',
            self::Manager => 'Acompanha as próprias equipes.',
            self::Operator => 'Cuida da operação: cadastros, jornadas e ajustes.',
            self::Employee => 'Registra e consulta as próprias marcações.',
        };
    }

    /**
     * Default permissions. Team scopes ("suas equipes") arrive with task 07.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Manager => [Permission::UsersViewAny, Permission::RolesViewAny],
            self::Operator, self::Employee => [],
        };
    }

    public function isLocked(): bool
    {
        return $this === self::Admin;
    }
}
