<?php

namespace App\Support\Demo;

use Carbon\CarbonImmutable;

/**
 * Antrean self-booking FIKTIF menunggu approval (prototipe /dev/screens/approvals, FR-81, BR-97).
 * Nominal = angka contoh. Bukti bayar = satu gambar contoh umum (bukan bukti asli, tanpa nama bank).
 * Lama penahanan slot dan layanan yang boleh dipesan sendiri belum diputuskan (OQ-29).
 */
class ApprovalFixture
{
    /** @return list<array<string, mixed>> urut dari yang paling lama menunggu */
    public static function pending(CarbonImmutable $now): array
    {
        $rows = [
            ['customer' => 'Rina Marlina', 'minutes' => 95, 'day' => 1, 'start' => '07.00', 'end' => '08.30', 'court' => 'Court 1', 'service' => 'rental', 'amount' => 375000, 'file' => 'image', 'size' => 812, 'duplicate' => false, 'conflict' => false],
            ['customer' => 'Hendra Gunawan', 'minutes' => 64, 'day' => 1, 'start' => '19.00', 'end' => '20.30', 'court' => 'Court 2', 'service' => 'rental', 'amount' => 375000, 'file' => 'image', 'size' => 1430, 'duplicate' => false, 'conflict' => true],
            ['customer' => 'Muhammad Rizky Pratama Wijayakusuma Hadiningrat', 'minutes' => 41, 'day' => 2, 'start' => '16.00', 'end' => '17.00', 'court' => 'Court 3', 'service' => 'coaching', 'amount' => 400000, 'file' => 'pdf', 'size' => 236, 'duplicate' => false, 'conflict' => false],
            ['customer' => 'Nadia Rahma', 'minutes' => 22, 'day' => 2, 'start' => '20.00', 'end' => '21.00', 'court' => 'Court 4', 'service' => 'rental', 'amount' => 250000, 'file' => 'image', 'size' => 655, 'duplicate' => true, 'conflict' => false],
            ['customer' => 'Yoga Pratama', 'minutes' => 6, 'day' => 3, 'start' => '08.00', 'end' => '09.30', 'court' => 'Court 1', 'service' => 'rental', 'amount' => 375000, 'file' => 'image', 'size' => 902, 'duplicate' => false, 'conflict' => false],
        ];

        return array_map(fn (array $r, int $i) => $r + [
            'id' => $i + 1,
            'code' => ['RQ7M2KXA', 'HN4P8WZE', 'MZ3R6YQB', 'NR9T2KDE', 'YP5W8MAC'][$i],
            'submitted_at' => $now->subMinutes($r['minutes']),
            'date' => $now->startOfDay()->addDays($r['day']),
        ], $rows, array_keys($rows));
    }
}
