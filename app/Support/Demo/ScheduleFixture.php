<?php

namespace App\Support\Demo;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Domain\Booking\Enums\SessionStatus;
use Carbon\CarbonImmutable;

/**
 * Data contoh FIKTIF untuk prototipe layar Tahap C (/dev/screens/*). Bukan data pemain nyata,
 * bukan master data resmi, dan tidak dipakai di luar APP_ENV=local. Hasil deterministik per tanggal
 * agar screenshot dapat diulang. Diganti query database saat modul M03/M04 dibangun.
 */
class ScheduleFixture
{
    public const OPEN_MINUTE = 6 * 60;   // BR-02: 06:00

    public const CLOSE_MINUTE = 22 * 60; // BR-02: 22:00

    public const SLOT_MINUTES = 30;

    /** Warna = nilai seed DESIGN_SYSTEM §2.3 (di aplikasi nyata dari master court, FR-07). */
    public static function courts(): array
    {
        return [
            ['id' => 1, 'name' => 'Court 1', 'color' => '#2F7D4B', 'physical' => true],
            ['id' => 2, 'name' => 'Court 2', 'color' => '#3A75A8', 'physical' => true],
            ['id' => 3, 'name' => 'Court 3', 'color' => '#7A55A3', 'physical' => true],
            ['id' => 4, 'name' => 'Court 4', 'color' => '#D9A441', 'physical' => true],
            ['id' => 5, 'name' => 'Off-Court', 'color' => '#5B6B60', 'physical' => false],
        ];
    }

    /** Court fisik saja: Off-Court bukan lapangan (BR-01), jadi tidak punya live court dan tidak dipesan pelanggan. */
    public static function physicalCourts(): array
    {
        return array_values(array_filter(self::courts(), fn ($c) => $c['physical']));
    }

    /** Metode bayar sesuai snapshot BR-27 (master data, tidak diterjemahkan). */
    public static function paymentMethods(): array
    {
        return ['TRANSFER', 'QRIS', 'CASH', 'AYO'];
    }

    /** Nama jenis kelas meniru snapshot BR-11 (master data, tidak diterjemahkan). */
    public static function classes(): array
    {
        return [
            ['name' => 'Private (1-on-1)', 'type' => 'coaching', 'capacity' => 1],
            ['name' => 'Semi-Private (Duo)', 'type' => 'coaching', 'capacity' => 2],
            ['name' => 'Trio', 'type' => 'coaching', 'capacity' => 3],
            ['name' => 'Group / Clinic (1:4)', 'type' => 'coaching', 'capacity' => 4],
            ['name' => 'Kids Academy', 'type' => 'coaching', 'capacity' => 4],
            ['name' => 'Ladies Clinic', 'type' => 'coaching', 'capacity' => 4],
            ['name' => 'Academy · Court', 'type' => 'academy', 'capacity' => 4],
            ['name' => 'Sewa Court (Tanpa Coaching)', 'type' => 'rental', 'capacity' => 4],
        ];
    }

    public static function coaches(): array
    {
        return ['Coach Andi', 'Coach Bayu Prasetyo Nugroho', 'Coach Citra', 'Coach Dimas'];
    }

    public static function players(): array
    {
        return [
            'Budi Santoso', 'Sari Wulandari', 'Dewi Lestari', 'Agus Saputra', 'Rina Marlina',
            'Hendra Gunawan', 'Putri Ayu', 'Yoga Pratama', 'Nadia Rahma', 'Fajar Nugraha',
            'Muhammad Rizky Pratama Wijayakusuma Hadiningrat', 'Lina Kusuma', 'Tono Wijaya', 'Maya Sari',
        ];
    }

    /** @return list<array<string, mixed>> sesi pada tanggal tersebut, urut court lalu jam */
    public static function sessionsFor(CarbonImmutable $date, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        mt_srand(crc32($date->toDateString()));

        $classes = self::classes();
        $players = self::players();
        $coaches = self::coaches();
        $sessions = [];

        foreach (self::courts() as $court) {
            $offCourt = ! $court['physical'];
            $t = self::OPEN_MINUTE + mt_rand(0, 4) * self::SLOT_MINUTES;

            while ($t < self::CLOSE_MINUTE) {
                $duration = [60, 90, 120][mt_rand(0, 2)];
                if ($t + $duration > self::CLOSE_MINUTE) {
                    break;
                }

                if (mt_rand(1, 100) <= ($offCourt ? 20 : 70)) {
                    $class = $offCourt
                        ? ['name' => 'Academy · Strength', 'type' => 'academy', 'capacity' => 4]
                        : $classes[mt_rand(0, count($classes) - 1)];
                    $start = $date->setTime(0, 0)->addMinutes($t);
                    $end = $start->addMinutes($duration);
                    $roll = mt_rand(1, 100);

                    $status = match (true) {
                        $roll <= 5 => SessionStatus::Cancelled,
                        $roll <= 9 => SessionStatus::Rescheduled,
                        $end->lessThanOrEqualTo($now) => SessionStatus::Completed,
                        default => SessionStatus::Scheduled,
                    };

                    $sessions[] = [
                        'id' => count($sessions) + 1,
                        'code' => strtoupper(substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 8)),
                        'court_id' => $court['id'],
                        'start_minute' => $t,
                        'end_minute' => $t + $duration,
                        'start' => $start->format('H.i'),
                        'end' => $end->format('H.i'),
                        'type' => $class['type'],
                        'class' => $class['name'],
                        'coach' => $class['type'] === 'rental' ? null : $coaches[mt_rand(0, count($coaches) - 1)],
                        'participant' => $players[mt_rand(0, count($players) - 1)],
                        'extra' => mt_rand(0, max(0, $class['capacity'] - 1)),
                        'status' => $status,
                        'payment' => [PaymentStatus::Paid, PaymentStatus::Paid, PaymentStatus::Partial, PaymentStatus::Unpaid][mt_rand(0, 3)],
                        'ball_boy' => mt_rand(1, 100) <= 30,
                    ];
                }

                $t += $duration + [0, 0, 30, 60][mt_rand(0, 3)];
            }
        }

        mt_srand();

        return self::withMultiCourtBooking($sessions);
    }

    /**
     * Satu booking multi-court per hari (BR-20): sesi Court 1 pertama yang slotnya kosong di Court 2
     * mendapat kembaran di Court 2 dengan kode booking yang sama. Peserta 2–4 hanya di sesi pertama (BR-21).
     */
    private static function withMultiCourtBooking(array $sessions): array
    {
        $overlaps = fn (array $a, array $b) => $a['start_minute'] < $b['end_minute'] && $a['end_minute'] > $b['start_minute'];
        $twin = null;

        foreach ($sessions as $i => $s) {
            if ($s['court_id'] !== 1 || $s['type'] !== 'rental' || $s['status'] === SessionStatus::Cancelled) {
                continue;
            }
            $court2 = array_filter($sessions, fn ($o) => $o['court_id'] === 2 && $overlaps($o, $s));
            if (! $court2) {
                $twin = $i;
                break;
            }
        }

        // Data acak per tanggal: bila tak ada sewa Court 1 yang slotnya kosong di Court 2, ubah sesi Court 1 pertama
        // menjadi sewa dan kosongkan slotnya di Court 2, supaya booking multi-court selalu ada.
        if ($twin === null) {
            foreach ($sessions as $i => $s) {
                if ($s['court_id'] === 1 && $s['status'] !== SessionStatus::Cancelled && $s['status'] !== SessionStatus::Rescheduled) {
                    $twin = $i;
                    $sessions[$i] = $s = array_merge($s, ['type' => 'rental', 'class' => 'Sewa Court (Tanpa Coaching)', 'coach' => null]);
                    $sessions = array_filter($sessions, fn ($o) => $o['court_id'] !== 2 || ! $overlaps($o, $s));
                    break;
                }
            }
        }

        if ($twin !== null) {
            $sessions[] = array_merge($sessions[$twin], ['id' => max(array_column($sessions, 'id')) + 1, 'court_id' => 2, 'extra' => 0]);
        }

        // Jaga kontrak "urut court lalu jam" setelah kembaran ditambahkan di akhir.
        usort($sessions, fn ($a, $b) => [$a['court_id'], $a['start_minute']] <=> [$b['court_id'], $b['start_minute']]);

        return $sessions;
    }
}
