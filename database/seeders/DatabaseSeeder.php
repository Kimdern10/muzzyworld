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
        $this->call(ContentSeeder::class);

        // Demo login, bookings and enquiries are for local testing only.
        if (app()->isLocal() || app()->runningUnitTests()) {
            $this->call(DemoSeeder::class);
        }
    }
}
