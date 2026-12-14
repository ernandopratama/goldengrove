<?php

namespace Database\Seeders;

use App\Domain\Staff\Enums\DeskRole;
use App\Models\AcademyPlan;
use App\Models\BusinessSetting;
use App\Models\ClassPrice;
use App\Models\ClassType;
use App\Models\Court;
use App\Models\CourtRate;
use App\Models\DeskCode;
use App\Models\DiscountReason;
use App\Models\MessageTemplate;
use App\Models\StaffMember;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk mesin lokal/test. Harga dan nama di sini karangan, bukan aturan bisnis;
 * data master asli menunggu dari tim v6 (OQ-39). Aman diulang: baris yang sudah ada tidak ditimpa.
 */
class DemoMasterDataSeeder extends Seeder
{
    private const SINCE = '2026-01-01';

    public function run(): void
    {
        foreach ([['court-g1', 'Green 1', '#2f6b4f'], ['court-g2', 'Green 2', '#4f8a63'], ['court-t1', 'Terra 1', '#b66d50'], ['court-t2', 'Terra 2', '#9a5840']] as $order => [$id, $name, $color]) {
            Court::firstOrCreate(['id' => $id], ['name' => $name, 'color' => $color, 'sort_order' => $order + 1]);
        }

        // id, nama, kategori, kapasitas, durasi, pakai coach, dasar harga, court termasuk, harga flat coach
        foreach ([
            ['cls-private', 'Private (1-on-1)', 'coaching', 1, 60, true, 'per_person_hour', false, true],
            ['cls-duo', 'Semi-Private (Duo)', 'coaching', 2, 60, true, 'per_person_hour', false, false],
            ['cls-trio', 'Trio', 'coaching', 3, 60, true, 'per_person_hour', false, false],
            ['cls-group', 'Group / Clinic (1:4)', 'coaching', 4, 90, true, 'per_person_hour', false, false],
            ['cls-kids', 'Kids Clinic', 'coaching', 6, 60, true, 'per_person_session', true, false],
            ['cls-academy', 'Academy Reguler', 'academy', 8, 120, true, 'package', true, false],
            ['cls-rental', 'Sewa Court (Tanpa Coaching)', 'rental', 4, 60, false, 'flat_hour', true, false],
        ] as [$id, $name, $category, $max, $duration, $coach, $basis, $included, $flat]) {
            ClassType::firstOrCreate(['id' => $id], [
                'name' => $name, 'category' => $category, 'max_participants' => $max, 'default_duration_min' => $duration,
                'uses_coach' => $coach, 'price_basis' => $basis, 'court_included' => $included, 'allow_coach_flat_price' => $flat,
            ]);
        }

        foreach ([['stf-arka', 'Coach Arka', 'head_coach'], ['stf-nara', 'Coach Nara', 'coach'], ['stf-sena', 'Coach Sena', 'coach'], ['stf-tirta', 'Coach Tirta', 'gym_coach'], ['stf-dodo', 'Dodo', 'ballboy'], ['stf-jaka', 'Jaka', 'ballboy'], ['stf-wira', 'Wira', 'ballboy']] as [$id, $name, $role]) {
            StaffMember::firstOrCreate(['id' => $id], ['name' => $name, 'role' => $role]);
        }

        foreach (['cls-private' => 300000, 'cls-duo' => 175000, 'cls-trio' => 140000, 'cls-group' => 120000, 'cls-kids' => 100000] as $class => $price) {
            ClassPrice::firstOrCreate(['id' => 'prc-'.$class], ['class_type_id' => $class, 'price_per_participant' => $price, 'valid_from' => self::SINCE]);
        }

        // Hanya saat tabel masih kosong, supaya tarif yang sudah diganti tidak muncul lagi.
        if (CourtRate::count() === 0) {
            foreach ([['rental', 'weekday', '07:00:00', '15:00:00', 150000], ['rental', 'weekday', '15:00:00', '22:00:00', 250000], ['rental', 'weekend', '07:00:00', '22:00:00', 275000], ['coaching', 'any', null, null, 100000]] as [$for, $day, $start, $end, $price]) {
                CourtRate::create(['applies_to' => $for, 'day_type' => $day, 'band' => 'flat', 'start_time' => $start, 'end_time' => $end, 'price_per_hour' => $price, 'valid_from' => self::SINCE, 'note' => 'Tarif contoh']);
            }
        }

        foreach (['rsn-1' => 'Promo contoh', 'rsn-2' => 'Member lama (contoh)', 'rsn-3' => 'Kompensasi jadwal'] as $id => $name) {
            DiscountReason::firstOrCreate(['id' => $id], ['name' => $name]);
        }

        foreach ([
            'brand_name' => 'Golden Grove', 'brand_tagline' => 'Padel (mode contoh)', 'company_name' => 'Golden Grove — Data Contoh',
            'bank_name' => 'BANK CONTOH', 'bank_account' => '000-000-0000', 'bank_holder' => 'Rekening Fiktif', 'whatsapp_confirm' => '0800-0000-0000',
            'address' => 'Alamat contoh, Malang', 'instagram' => '@contoh', 'ticket_note' => 'Tiket contoh. Datang 10 menit sebelum jadwal.',
            'invoice_terms' => 'Invoice contoh, bukan tagihan sungguhan.',
            // Parameter hitungan (angka contoh, menunggu angka asli: OQ-39).
            'ballboy_fee_per_hour' => '50000', 'ballboy_commission_per_hour' => '30000',
            'commission_pct_coach' => '40', 'commission_pct_head_coach' => '50', 'commission_academy_per_hour' => '75000',
        ] as $key => $value) {
            BusinessSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        AcademyPlan::firstOrCreate(['id' => 'plan-4'], ['name' => 'Academy 4x / bulan', 'sessions_per_month' => 4, 'standard_price' => 600000]);
        AcademyPlan::firstOrCreate(['id' => 'plan-8'], ['name' => 'Academy 8x / bulan', 'sessions_per_month' => 8, 'standard_price' => 1100000]);

        foreach (require __DIR__.'/data/message_templates.php' as $order => [$key, $description, $body]) {
            MessageTemplate::firstOrCreate(['key' => $key], ['description' => $description, 'body' => $body, 'sort_order' => $order + 1]);
        }

        // Kode contoh, hanya untuk lokal/test. Di server asli pakai `php artisan desk:code`.
        foreach ([['Admin Contoh', DeskRole::Admin, '111111'], ['Front Office Contoh', DeskRole::FrontOffice, '222222']] as [$name, $role, $code]) {
            DeskCode::firstOrCreate(['name' => $name], ['role' => $role, 'code_hash' => DeskCode::hashCode($code)]);
        }
    }
}
