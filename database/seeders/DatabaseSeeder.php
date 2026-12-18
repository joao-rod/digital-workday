<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Production-safe seeders only (no factories/Faker).
     */
    public function run(): void
    {
        $this->call(PlatformAdminSeeder::class);
    }
}
