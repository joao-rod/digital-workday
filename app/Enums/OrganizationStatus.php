<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum OrganizationStatus: string implements HasColor, HasIcon, HasLabel
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Inactive = 'inactive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Ativa',
            self::Suspended => 'Suspensa',
            self::Inactive => 'Inativa',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Inactive => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Active => Heroicon::OutlinedCheckCircle,
            self::Suspended => Heroicon::OutlinedPauseCircle,
            self::Inactive => Heroicon::OutlinedXCircle,
        };
    }

    public function getUnavailableMessage(): string
    {
        return match ($this) {
            self::Active => '',
            self::Suspended => 'O acesso a esta organização está suspenso temporariamente. Procure o responsável pela sua empresa.',
            self::Inactive => 'Esta organização foi desativada e não está mais disponível.',
        };
    }
}
