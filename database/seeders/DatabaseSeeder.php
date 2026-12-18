<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seeders seguros para produção (sem factories/Faker).
     */
    public function run(): void
    {
        $this->call(PlatformAdminSeeder::class);
    }
}
