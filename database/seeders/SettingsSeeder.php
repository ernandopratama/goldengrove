<?php

namespace Database\Seeders;

use App\Domain\Settings\Setting;
use Illuminate\Database\Seeder;

/**
 * Seed pengaturan yang nilainya diketahui: nama usaha (D-035), jam operasional (BR-02), dan ambang keaktifan
 * pemain (D-049: Active ≤ 30, Returning ≤ 90 hari). Rekening dan fee ball boy sengaja tidak di-seed:
 * nilainya milik pemilik (BR-37, BR-52).
 * Aman dijalankan ulang; tidak menimpa perubahan admin.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'business.name' => 'Golden Grove Society',
            'operating.open' => '06:00',
            'operating.close' => '22:00',
            'crm.active_days' => 30,
            'crm.returning_days' => 90,
        ] as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
