<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Values are PHP date format strings.
 */
enum TimeFormat: string implements HasLabel
{
    case TwentyFourHours = 'H:i';
    case TwelveHours = 'h:i A';

    public function getLabel(): string
    {
        return match ($this) {
            self::TwentyFourHours => '24 horas (18:30)',
            self::TwelveHours => '12 horas (06:30 PM)',
        };
    }
}
