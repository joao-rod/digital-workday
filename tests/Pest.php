<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Feature tests boot the app on a fresh in-memory SQLite database (phpunit.xml).

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
