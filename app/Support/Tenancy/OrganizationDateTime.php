<?php

namespace App\Support\Tenancy;

use App\Enums\DateFormat;
use App\Enums\TimeFormat;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Values are stored in UTC and converted only for display. Without a current
 * organization (e.g. admin panel) it falls back to platform.timezone.
 */
class OrganizationDateTime
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function timezone(): string
    {
        return $this->current->get()->timezone ?? config('platform.timezone');
    }

    public function dateFormat(): string
    {
        return ($this->current->get()->date_format ?? DateFormat::DayMonthYear)->value;
    }

    public function timeFormat(): string
    {
        return ($this->current->get()->time_format ?? TimeFormat::TwentyFourHours)->value;
    }

    public function dateTimeFormat(): string
    {
        return $this->dateFormat().' '.$this->timeFormat();
    }

    public function toLocal(DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value)->setTimezone($this->timezone());
    }

    public function date(?DateTimeInterface $value): string
    {
        return $value === null ? '' : $this->toLocal($value)->format($this->dateFormat());
    }

    public function time(?DateTimeInterface $value): string
    {
        return $value === null ? '' : $this->toLocal($value)->format($this->timeFormat());
    }

    public function dateTime(?DateTimeInterface $value): string
    {
        return $value === null ? '' : $this->toLocal($value)->format($this->dateTimeFormat());
    }

    /**
     * @return array<string, string>
     */
    public static function timezoneOptions(): array
    {
        $identifiers = DateTimeZone::listIdentifiers();

        return array_combine($identifiers, array_map(
            fn (string $timezone): string => str_replace(['_', '/'], [' ', ' / '], $timezone),
            $identifiers,
        ));
    }
}
