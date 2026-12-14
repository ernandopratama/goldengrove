<?php

namespace App\Support\Demo;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Domain\Booking\Enums\SessionStatus;
use App\Domain\Display\Enums\CourtDayStatus;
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

    /** Prototipe OQ-39: tanggal libur venue fiktif (bulan-hari). Aturan penutupan sebenarnya belum diputuskan. */
    private const PROTOTYPE_HOLIDAYS = ['11-26', '12-25', '01-01'];

    /** Prototipe: jam terpakai per hari yang ditampilkan sebagai "Penuh". Data contoh tidak pernah mengisi 16 jam penuh. */
    public const PROTOTYPE_FULL_HOURS = 12.0;

    /** Prototipe: sekitar 1 dari 6 hari court dianggap tanpa booking, agar status Tersedia ikut terlihat. */
    public static function isQuietDay(CarbonImmutable $date, int $courtId): bool
    {
        return crc32('quiet|'.$date->toDateString().'|'.$courtId) % 6 === 0;
    }

    /** Semua sesi satu court pada satu hari, urut jam mulai. Hari "tanpa booking" prototipe (kecuali hari ini) kosong, sama dengan kalender. */
    public static function courtDaySessions(CarbonImmutable $day, int $courtId, CarbonImmutable $now): array
    {
        if (! $day->isSameDay($now) && self::isQuietDay($day, $courtId)) {
            return [];
        }

        $list = array_values(array_filter(self::sessionsFor($day, $now), fn ($s) => $s['court_id'] === $courtId));
        usort($list, fn ($a, $b) => $a['start_minute'] <=> $b['start_minute']);

        return $list;
    }

    /**
     * Status harian satu court untuk kalender. Libur (seluruh venue) dan Perawatan (satu court) adalah contoh fiktif
     * (OQ-39); sisanya turunan dari jam terpakai. Urutan prioritas: Libur, Perawatan, Penuh, Sebagian terisi, Tersedia.
     */
    public static function dayStatus(CarbonImmutable $date, int $courtId, float $hours): CourtDayStatus
    {
        return match (true) {
            in_array($date->format('m-d'), self::PROTOTYPE_HOLIDAYS, true) => CourtDayStatus::Holiday,
            crc32($date->toDateString().'|'.$courtId) % 23 === 0 => CourtDayStatus::Maintenance,
            $hours >= self::PROTOTYPE_FULL_HOURS => CourtDayStatus::Full,
            $hours > 0 => CourtDayStatus::Partial,
            default => CourtDayStatus::Available,
        };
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
        $court2 = array_filter($sessions, fn ($s) => $s['court_id'] === 2);

        foreach ($sessions as $s) {
            if ($s['court_id'] !== 1 || $s['type'] !== 'rental' || $s['status'] === SessionStatus::Cancelled) {
                continue;
            }
            $free = ! array_filter($court2, fn ($o) => $o['start_minute'] < $s['end_minute'] && $o['end_minute'] > $s['start_minute']);
            if ($free) {
                $sessions[] = array_merge($s, ['id' => count($sessions) + 1, 'court_id' => 2, 'extra' => 0]);
                break;
            }
        }

        // Jaga kontrak "urut court lalu jam" setelah kembaran ditambahkan di akhir.
        usort($sessions, fn ($a, $b) => [$a['court_id'], $a['start_minute']] <=> [$b['court_id'], $b['start_minute']]);

        return $sessions;
    }
}
