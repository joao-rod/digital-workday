<?php

use App\Enums\DateFormat;
use App\Enums\TimeFormat;
use App\Models\Organization;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\OrganizationDateTime;
use Carbon\CarbonImmutable;

it('exibe data e hora no fuso e nos formatos da organização', function () {
    $org = Organization::factory()->make([
        'timezone' => 'America/Sao_Paulo',
        'date_format' => DateFormat::DayMonthYear,
        'time_format' => TimeFormat::TwentyFourHours,
    ]);
    app(CurrentOrganization::class)->set($org);
    $utc = CarbonImmutable::parse('2026-12-31 02:30:00', 'UTC');

    $formatter = app(OrganizationDateTime::class);

    expect($formatter->dateTime($utc))->toBe('30/12/2026 23:30')
        ->and($formatter->date($utc))->toBe('30/12/2026')
        ->and($formatter->time($utc))->toBe('23:30')
        ->and($formatter->date(null))->toBe('');
});

it('respeita o formato de 12 horas e o formato ISO', function () {
    app(CurrentOrganization::class)->set(Organization::factory()->make([
        'timezone' => 'UTC',
        'date_format' => DateFormat::YearMonthDay,
        'time_format' => TimeFormat::TwelveHours,
    ]));

    expect(app(OrganizationDateTime::class)->dateTime(CarbonImmutable::parse('2026-12-31 18:05', 'UTC')))
        ->toBe('2026-12-31 06:05 PM');
});

it('usa o fuso da plataforma quando não há organização atual', function () {
    config()->set('platform.timezone', 'America/Sao_Paulo');

    expect(app(OrganizationDateTime::class)->time(CarbonImmutable::parse('2026-06-01 12:00', 'UTC')))
        ->toBe('09:00');
});
