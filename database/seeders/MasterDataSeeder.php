<?php

namespace Database\Seeders;

use App\Domain\MasterData\Models\ClassType;
use App\Domain\MasterData\Models\Court;
use App\Domain\MasterData\Models\CourtRate;
use App\Domain\MasterData\Models\Package;
use App\Domain\MasterData\Models\PaymentMethod;
use App\Domain\MasterData\Models\PeakHour;
use Illuminate\Database\Seeder;

/**
 * Seed master dari snapshot sistem lama (BR-01, BR-11; DATABASE §5). Harga adalah data seed, bukan konstanta kode.
 * Aman dijalankan ulang: hanya menambah yang belum ada, tidak menimpa perubahan admin.
 *
 * Asumsi yang perlu konfirmasi pemilik: klasifikasi mengikuti aturan teks lama BR-12 (OQ-18 belum final);
 * durasi standar 60 menit dan skema harga tetap "tidak" belum ada di snapshot.
 * Coach dan staf tidak di-seed (data pribadi; diisi lewat UI).
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // Warna court: DESIGN_SYSTEM §2.3 (D-036). Off-Court tanpa warna khusus.
        $courts = [
            ['Court 1', false, '#2F7D4B'],
            ['Court 2', false, '#3A75A8'],
            ['Court 3', false, '#7A55A3'],
            ['Court 4', false, '#D9A441'],
            ['Off-Court', true, null],
        ];
        foreach ($courts as $i => [$name, $off, $color]) {
            Court::firstOrCreate(['name' => $name], ['is_off_court' => $off, 'color' => $color, 'sort_order' => $i + 1]);
        }

        $classes = [
            ['Private (1-on-1)', 'coaching', 1, 400000],
            ['Semi-Private (Duo)', 'coaching', 2, 250000],
            ['Trio', 'coaching', 3, 200000],
            ['Group / Clinic (1:4)', 'coaching', 4, 175000],
            ['Kids Academy', 'coaching', 4, 150000],
            ['Ladies Clinic', 'coaching', 4, 175000],
            ['Academy · Court', 'academy', 4, 0],
            ['Academy Privat · Court', 'academy', 2, 0],
            ['Academy · Strength', 'academy', 4, 0],
            ['Sewa Court (Tanpa Coaching)', 'court_rental', 4, 0],
        ];
        foreach ($classes as [$name, $category, $max, $price]) {
            ClassType::firstOrCreate(['name' => $name], ['category' => $category, 'max_participants' => $max, 'price_per_participant' => $price]);
        }

        // Tarif court: snapshot `Referensi & Data Master` blok 6 (13-11-2026), semua 16 baris termasuk riwayat versi.
        // Baris Sep/Okt (Rp80.000/Rp100.000) tampak seperti uji coba tetapi disalin apa adanya; admin dapat menonaktifkan.
        // Aturan "non-sewa selalu Off Peak sejak 2026-11-05" (BR-32, OQ-06) bukan data tarif dan belum diimplementasikan.
        $rates = [
            ['2026-01-01', 200000, 250000, 250000, 300000], // weekday off, weekday peak, weekend off, weekend peak
            ['2026-10-01', 100000, 100000, 100000, 100000],
            ['2026-11-05', 100000, 150000, 100000, 150000],
        ];
        foreach ($rates as [$from, $wdOff, $wdPeak, $weOff, $wePeak]) {
            foreach ([['weekday', 'off_peak', $wdOff], ['weekday', 'peak', $wdPeak], ['weekend', 'off_peak', $weOff], ['weekend', 'peak', $wePeak]] as [$day, $period, $price]) {
                CourtRate::firstOrCreate(['day_type' => $day, 'period' => $period, 'effective_from' => $from], ['price_per_hour' => $price]);
            }
        }
        // Versi 2026-09-01: keempat kombinasi Rp80.000 (Weekend Peak ada di baris terakhir sheet).
        foreach ([['weekday', 'off_peak'], ['weekday', 'peak'], ['weekend', 'off_peak'], ['weekend', 'peak']] as [$day, $period]) {
            CourtRate::firstOrCreate(['day_type' => $day, 'period' => $period, 'effective_from' => '2026-09-01'], ['price_per_hour' => 80000]);
        }

        // Peak hour: semua hari 17:00-22:00 (BR-31).
        foreach (range(1, 7) as $day) {
            PeakHour::firstOrCreate(['day_of_week' => $day], ['start_time' => '17:00', 'end_time' => '22:00']);
        }

        // Paket coaching: `Referensi & Data Master` blok 11 (diskon %). Kuota 5/10/15 dari nama paket; "Tanpa Paket" dan
        // "Grove Team" tanpa kuota (custom). Masa berlaku kosong sampai OQ-19 dijawab.
        foreach ([['Tanpa Paket', null, '0'], ['Paket 5x', 5, '0.05'], ['Paket 10x', 10, '0.10'], ['Paket 15x', 15, '0.15'], ['Grove Team', null, '0.30']] as [$name, $quota, $rate]) {
            Package::firstOrCreate(['name' => $name], ['type' => 'coaching', 'session_quota' => $quota, 'discount_rate' => $rate]);
        }

        foreach ([['AYO', true], ['TRANSFER', false], ['QRIS', false], ['CASH', false]] as [$name, $channel]) {
            PaymentMethod::firstOrCreate(['name' => $name], ['is_channel' => $channel]);
        }
    }
}
