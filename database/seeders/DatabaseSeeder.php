<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DatabaseSeeder dilewati di environment production agar data dummy tidak masuk.');

            return;
        }

        $this->call([
            WhitelistSeeder::class,
            UserSeeder::class,
            OrganizationSeeder::class,
        ]);
    }
}
