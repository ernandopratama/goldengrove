<?php

namespace App\Support\Demo;

use App\Domain\Billing\Enums\PaymentStatus;
use Carbon\CarbonImmutable;

/**
 * Booking FIKTIF untuk prototipe daftar/detail booking dan invoice (/dev/screens/bookings).
 * Disusun dari ScheduleFixture: sesi dengan kode booking yang sama = satu booking (BR-20).
 *
 * PENTING: semua nominal di sini ANGKA CONTOH untuk tata letak, bukan tarif Golden Grove dan bukan
 * hasil mesin harga (M07 belum dibangun; aturan harga BR-30–BR-38 dan OQ-05/OQ-06 belum final).
 */
class BookingFixture
{
    /** Hari yang dicakup daftar booking: kemarin s.d. 5 hari ke depan. */
    public const DAYS_BEFORE = 1;

    public const DAYS_AFTER = 5;

    /** @return list<array<string, mixed>> booking terbaru (tanggal, jam) lebih dulu */
    public static function all(CarbonImmutable $now): array
    {
        $courts = array_column(ScheduleFixture::courts(), 'name', 'id');
        $bookings = [];

        for ($d = -self::DAYS_BEFORE; $d <= self::DAYS_AFTER; $d++) {
            $date = $now->startOfDay()->addDays($d);

            foreach (ScheduleFixture::sessionsFor($date, $now) as $session) {
                $session['court'] = $courts[$session['court_id']];
                $session['lines'] = self::lines($session);
                $bookings[$session['code']]['sessions'][] = $session;
                $bookings[$session['code']]['date'] = $date;
            }
        }

        $result = [];
        foreach ($bookings as $code => $booking) {
            $sessions = $booking['sessions'];
            $first = $sessions[0];
            $total = array_sum(array_map(fn ($s) => array_sum(array_column($s['lines'], 'amount')), $sessions));
            // Booking batal/reschedule tidak ditagih (BR-28): tanpa status bayar, bukan "Lunas".
            // Total 0 pada booking aktif (academy, BR-12) memang tidak ada yang perlu dibayar.
            $payment = match (true) {
                ! $first['status']->isActive() => null,
                $total === 0 => PaymentStatus::Paid,
                default => $first['payment'],
            };
            $paid = match ($payment) {
                PaymentStatus::Paid => $total,
                PaymentStatus::Partial => intdiv($total, 2),
                PaymentStatus::Unpaid, null => 0,
            };

            $result[] = [
                'code' => $code,
                'date' => $booking['date'],
                'start' => $first['start'],
                'end' => $first['end'],
                'courts' => array_column($sessions, 'court'),
                'participant' => $first['participant'],
                'extra' => $first['extra'],
                'class' => $first['class'],
                'type' => $first['type'],
                'coach' => $first['coach'],
                'status' => $first['status'],
                'payment' => $payment,
                'sessions' => $sessions,
                'total' => $total,
                'paid' => $paid,
                'payments' => $paid > 0 ? [[
                    'date' => $booking['date']->subDays(1),
                    'method' => ScheduleFixture::paymentMethods()[crc32($code) % 3],
                    'amount' => $paid,
                ]] : [],
            ];
        }

        usort($result, fn ($a, $b) => [$b['date'], $b['start']] <=> [$a['date'], $a['start']]);

        return $result;
    }

    /** Booking aktif yang masih punya sisa tagihan (DP atau belum bayar). Dipakai beranda dan filter daftar. */
    public static function isOutstanding(array $booking): bool
    {
        return in_array($booking['payment'], [PaymentStatus::Partial, PaymentStatus::Unpaid], true);
    }

    public static function find(string $code, CarbonImmutable $now): ?array
    {
        foreach (self::all($now) as $booking) {
            if ($booking['code'] === $code) {
                return $booking;
            }
        }

        return null;
    }

    /**
     * Baris rincian per sesi (struktur mengikuti BR-50). Nominal CONTOH. Sesi Dibatalkan/Reschedule
     * tidak ditagih (BR-28); sesi academy ditagih lewat paket bulanan (BR-12), jadi Rp0 per sesi.
     */
    private static function lines(array $s): array
    {
        if (! $s['status']->isActive()) {
            return [];
        }

        $hours = ($s['end_minute'] - $s['start_minute']) / 60;
        $pax = $s['extra'] + 1;
        $lines = [];

        if ($s['type'] === 'coaching') {
            $lines[] = ['kind' => 'coaching', 'pax' => $pax, 'hours' => $hours, 'amount' => (int) round(150000 * $pax * $hours, -3)];
        }
        if ($s['type'] === 'academy') {
            $lines[] = ['kind' => 'academy', 'pax' => $pax, 'hours' => $hours, 'amount' => 0];
        }
        if ($s['type'] === 'rental') {
            $lines[] = ['kind' => 'court', 'pax' => $pax, 'hours' => $hours, 'amount' => (int) round(250000 * $hours, -3)];
        }
        if ($s['ball_boy']) {
            $lines[] = ['kind' => 'ball_boy', 'pax' => $pax, 'hours' => $hours, 'amount' => (int) round(40000 * $hours, -3)];
        }

        return $lines;
    }
}
