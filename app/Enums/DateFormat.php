<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Values are PHP date format strings.
 */
enum DateFormat: string implements HasLabel
{
    case DayMonthYear = 'd/m/Y';
    case YearMonthDay = 'Y-m-d';
    case MonthDayYear = 'm/d/Y';

    public function getLabel(): string
    {
        return match ($this) {
            self::DayMonthYear => 'dd/mm/aaaa (31/12/2026)',
            self::YearMonthDay => 'aaaa-mm-dd (2026-12-31)',
            self::MonthDayYear => 'mm/dd/aaaa (12/31/2026)',
        };
    }
}
