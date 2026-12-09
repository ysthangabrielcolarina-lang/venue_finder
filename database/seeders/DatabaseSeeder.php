<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Production gets only the reference data and the database privileges.
        // The sample accounts (password "password") and sample venues must never
        // be created on a real server.
        if (app()->isProduction()) {
            $this->call([
                BarangaySeeder::class,
                AmenitySeeder::class,
                RolesSeeder::class,
            ]);

            return;
        }

        $this->call([
            BarangaySeeder::class,
            AmenitySeeder::class,
            UserSeeder::class,
            VenueSeeder::class,
            RolesSeeder::class, // last: the tables exist by now
        ]);
    }
}