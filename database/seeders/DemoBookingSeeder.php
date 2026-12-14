<?php

namespace Database\Seeders;

use App\Domain\Booking\BookingService;
use App\Models\Booking;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;

/** Beberapa booking CONTOH di sekitar hari ini, hanya untuk mesin lokal dan hanya bila belum ada booking. */
class DemoBookingSeeder extends Seeder
{
    public function run(BookingService $bookings): void
    {
        if (Booking::exists()) {
            return;
        }

        // hari ke depan, mulai, selesai, kelas, court, coach, nama fiktif
        foreach ([
            [0, '08:00', '09:00', 'cls-private', 'court-g1', 'stf-nara', 'Alin Cemara'],
            [0, '10:00', '11:00', 'cls-rental', 'court-t1', null, 'Bayu Melati'],
            [0, '16:00', '17:30', 'cls-group', 'court-t2', 'stf-sena', 'Citra Kenanga'],
            [0, '19:00', '20:00', 'cls-duo', 'court-g2', 'stf-arka', 'Dimas Akasia'],
            [1, '07:00', '08:00', 'cls-rental', 'court-g1', null, 'Elok Flamboyan'],
            [1, '17:00', '18:00', 'cls-private', 'court-g2', 'stf-arka', 'Fajar Bambu'],
            [2, '09:00', '10:00', 'cls-trio', 'court-t1', 'stf-nara', 'Gita Anggrek'],
            [3, '18:00', '19:00', 'cls-rental', 'court-t2', null, 'Hadi Beringin'],
        ] as [$days, $start, $end, $class, $court, $coach, $name]) {
            try {
                $bookings->create([
                    'class_type_id' => $class, 'date' => today()->addDays($days)->toDateString(), 'start' => $start, 'end' => $end,
                    'court_ids' => [$court], 'coach_id' => $coach, 'customer_name' => $name,
                ], 'Data contoh');
            } catch (ValidationException $e) {
                $this->command?->warn($e->getMessage());
            }
        }
    }
}
