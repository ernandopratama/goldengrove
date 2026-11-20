<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Tanpa akun/password bawaan (SR-02). Buat Superadmin dengan `php artisan gg:create-superadmin`.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, MasterDataSeeder::class, SettingsSeeder::class]);
    }
}
