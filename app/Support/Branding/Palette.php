<?php

namespace App\Support\Branding;

/**
 * Default platform palette, matching the logo (public/images/logo*.svg).
 */
final class Palette
{
    /** 600 is the main brand color; 500→700 is the logomark gradient. */
    public const array PRIMARY = [
        50 => '#eff6ff',
        100 => '#dbeafe',
        200 => '#bfdbfe',
        300 => '#93c5fd',
        400 => '#60a5fa',
        500 => '#3b82f6',
        600 => '#2563eb',
        700 => '#1d4ed8',
        800 => '#1e40af',
        900 => '#1e3a8a',
        950 => '#172554',
    ];

    public const array GRAY = [
        50 => '#f8fafc',
        100 => '#f1f5f9',
        200 => '#e2e8f0',
        300 => '#cbd5e1',
        400 => '#94a3b8',
        500 => '#64748b',
        600 => '#475569',
        700 => '#334155',
        800 => '#1e293b',
        900 => '#0f172a',
        950 => '#020617',
    ];

    /** Single 500 shade: Filament generates the rest of the scale. */
    public const string INFO = '#0ea5e9';

    public const string SUCCESS = '#10b981';

    public const string WARNING = '#f59e0b';

    public const string DANGER = '#f43f5e';

    /**
     * @return array<string, array<int, string>|string>
     */
    public static function colors(): array
    {
        return [
            'primary' => self::PRIMARY,
            'gray' => self::GRAY,
            'info' => self::INFO,
            'success' => self::SUCCESS,
            'warning' => self::WARNING,
            'danger' => self::DANGER,
        ];
    }
}
