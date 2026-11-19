<?php

namespace App\Support\Demo;

use App\Domain\Booking\Enums\ApprovalStatus;
use Carbon\CarbonImmutable;

/**
 * Data FIKTIF portal pelanggan (prototipe /dev/screens/portal*, FR-78, FR-79, FR-83).
 * Satu pelanggan contoh dengan satu booking per status approval. Alasan tolak = contoh teks.
 * Lama penahanan slot, layanan self-booking, dan langkah setelah ditolak belum diputuskan (OQ-29).
 */
class PortalFixture
{
    /** @return list<array<string, mixed>> booking milik pelanggan contoh, terbaru di atas */
    public static function myBookings(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $rows = [
            ['code' => 'PB3K7MXA', 'status' => ApprovalStatus::PendingApproval, 'date' => $today->addDays(3), 'start' => '19.00', 'end' => '20.30', 'court' => 'Court 2', 'service' => 'rental', 'submitted' => $now->subHours(2)],
            ['code' => 'PC8N2QWE', 'status' => ApprovalStatus::Approved, 'date' => $today->addDays(1), 'start' => '07.00', 'end' => '08.00', 'court' => 'Court 1', 'service' => 'rental', 'submitted' => $now->subDays(2)],
            ['code' => 'PD5R9TYB', 'status' => ApprovalStatus::Approved, 'date' => $today, 'start' => '20.00', 'end' => '21.00', 'court' => 'Court 4', 'service' => 'coaching', 'submitted' => $now->subDays(4)],
            ['code' => 'PE4W6ZKD', 'status' => ApprovalStatus::Rejected, 'date' => $today->addDays(2), 'start' => '18.00', 'end' => '19.00', 'court' => 'Court 3', 'service' => 'rental', 'submitted' => $now->subDays(1), 'reason' => 'Nominal di bukti transfer tidak sama dengan tagihan.'],
            ['code' => 'PF7H3LMC', 'status' => ApprovalStatus::Expired, 'date' => $today->subDays(1), 'start' => '16.00', 'end' => '17.30', 'court' => 'Court 2', 'service' => 'rental', 'submitted' => $now->subDays(5)],
            ['code' => 'PG2J8NPA', 'status' => ApprovalStatus::Cancelled, 'date' => $today->subDays(6), 'start' => '09.00', 'end' => '10.00', 'court' => 'Court 1', 'service' => 'rental', 'submitted' => $now->subDays(9)],
        ];

        return array_map(fn (array $r) => $r + [
            // BR-100 / D-020: batas ubah/batal = tanggal H-1 dari tanggal jadwal. Jam akhir pada H-1 menunggu OQ-30.
            'deadline' => $r['date']->subDay(),
            'can_change' => $r['status'] === ApprovalStatus::Approved && $today->lessThanOrEqualTo($r['date']->subDay()),
        ], $rows);
    }

    /**
     * Jam mulai yang kosong per court untuk blok 60 menit (FR-78). Hanya jam, tanpa nama pemain (SR-38).
     *
     * @return array<int, list<string>> court_id => ['07.00', ...]
     */
    public static function freeStarts(CarbonImmutable $date, CarbonImmutable $now): array
    {
        $busy = self::busy($date, $now);
        $earliest = $date->isSameDay($now) ? $now->hour * 60 + $now->minute : 0;
        $free = [];

        foreach (ScheduleFixture::physicalCourts() as $court) {
            $mine = array_filter($busy, fn ($s) => $s['court_id'] === $court['id']);
            $free[$court['id']] = [];
            for ($t = ScheduleFixture::OPEN_MINUTE; $t + 60 <= ScheduleFixture::CLOSE_MINUTE; $t += ScheduleFixture::SLOT_MINUTES) {
                $clash = array_filter($mine, fn ($s) => $s['start_minute'] < $t + 60 && $s['end_minute'] > $t);
                if ($t > $earliest && ! $clash) {
                    $free[$court['id']][] = sprintf('%02d.%02d', intdiv($t, 60), $t % 60);
                }
            }
        }

        return $free;
    }

    /** Menit akhir terjauh yang masih kosong sejak $start di court tersebut (untuk pilihan durasi). */
    public static function freeUntil(CarbonImmutable $date, CarbonImmutable $now, int $courtId, int $start): int
    {
        $later = array_filter(self::busy($date, $now), fn ($s) => $s['court_id'] === $courtId && $s['end_minute'] > $start);

        return min([ScheduleFixture::CLOSE_MINUTE, ...array_column($later, 'start_minute')]);
    }

    private static function busy(CarbonImmutable $date, CarbonImmutable $now): array
    {
        return array_filter(ScheduleFixture::sessionsFor($date, $now), fn ($s) => $s['status']->isActive());
    }
}
