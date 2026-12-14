<?php

namespace App\Support\Demo;

use App\Domain\Booking\Enums\ApprovalStatus;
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

    /**
     * Pengajuan yang sudah diputuskan (tab Disetujui dan Ditolak). Semua FIKTIF; alasan tolak adalah contoh.
     * Siapa yang memutuskan tidak ditampilkan: pemisahan tugas approval masih OQ-35.
     *
     * @return list<array<string, mixed>> urut dari keputusan terbaru
     */
    public static function decided(CarbonImmutable $now, ApprovalStatus $status): array
    {
        $rows = match ($status) {
            ApprovalStatus::Approved => [
                ['customer' => 'Lestari Wulandari', 'code' => 'DW8K3PQA', 'decided' => 40, 'day' => 1, 'start' => '10.00', 'end' => '11.00', 'court' => 'Court 2', 'service' => 'rental', 'amount' => 250000, 'file' => 'image', 'size' => 704],
                ['customer' => 'Bagas Prakoso', 'code' => 'BG4M7XNE', 'decided' => 130, 'day' => 1, 'start' => '17.00', 'end' => '18.30', 'court' => 'Court 1', 'service' => 'rental', 'amount' => 375000, 'file' => 'image', 'size' => 981],
                ['customer' => 'Citra Maharani', 'code' => 'CM2R9TYB', 'decided' => 310, 'day' => 2, 'start' => '09.00', 'end' => '10.00', 'court' => 'Court 3', 'service' => 'coaching', 'amount' => 400000, 'file' => 'pdf', 'size' => 244],
                ['customer' => 'Eko Wibisono', 'code' => 'EK6W5ZHC', 'decided' => 1500, 'day' => 3, 'start' => '19.00', 'end' => '20.00', 'court' => 'Court 4', 'service' => 'rental', 'amount' => 250000, 'file' => 'image', 'size' => 612],
            ],
            ApprovalStatus::Rejected => [
                ['customer' => 'Gita Permata', 'code' => 'GP3N8KVD', 'decided' => 95, 'day' => 1, 'start' => '20.00', 'end' => '21.00', 'court' => 'Court 2', 'service' => 'rental', 'amount' => 250000, 'file' => 'image', 'size' => 530, 'reason' => 'Nomor referensi pada bukti tidak dapat diverifikasi.'],
                ['customer' => 'Anton Surya', 'code' => 'AS7T2RMF', 'decided' => 1700, 'day' => 2, 'start' => '07.00', 'end' => '08.00', 'court' => 'Court 1', 'service' => 'rental', 'amount' => 250000, 'file' => 'image', 'size' => 288, 'reason' => 'Bukti tidak terbaca. Mohon unggah ulang dengan foto yang jelas.'],
            ],
            default => [],
        };
        $base = $status === ApprovalStatus::Approved ? 11 : 21;

        return array_map(fn (array $r, int $i) => $r + [
            'id' => $base + $i,
            'status' => $status,
            'reason' => null,
            'duplicate' => false,
            'conflict' => false,
            'submitted_at' => $now->subMinutes($r['decided'] + 25),
            'decided_at' => $now->subMinutes($r['decided']),
            'date' => $now->startOfDay()->addDays($r['day']),
        ], $rows, array_keys($rows));
    }

    /** @return list<array<string, mixed>> */
    public static function forTab(string $tab, CarbonImmutable $now): array
    {
        return match ($tab) {
            'approved' => self::decided($now, ApprovalStatus::Approved),
            'rejected' => self::decided($now, ApprovalStatus::Rejected),
            default => self::pending($now),
        };
    }
}
