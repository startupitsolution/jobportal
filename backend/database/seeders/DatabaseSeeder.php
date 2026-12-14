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
        $this->call([
            AccessControlSeeder::class,
            MasterDataSeeder::class,
            PlatformConfigSeeder::class,
        ]);

        // Demo data only in non-production environments
        if (!app()->environment('production')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
