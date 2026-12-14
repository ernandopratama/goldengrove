<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Data contoh dan kode staf contoh tidak pernah masuk ke production.
        if (app()->environment('local', 'testing')) {
            $this->call(DemoMasterDataSeeder::class);
        }

        if (app()->environment('local')) {
            $this->call(DemoBookingSeeder::class);
        }
    }
}
