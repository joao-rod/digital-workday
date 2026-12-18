<?php

use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\CurrentOrganization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Feature tests boot the app on a fresh in-memory SQLite database (phpunit.xml).

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Reproduces what the app panel middleware does on a real tenant request.
 */
function actingInOrganization(User $user, Organization $organization): void
{
    test()->actingAs($user);
    Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('app'));
    Filament\Facades\Filament::setTenant($organization);
    Filament\Facades\Filament::bootCurrentPanel();
    app(CurrentOrganization::class)->set($organization);
}
