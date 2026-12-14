<?php

namespace App\Domain\Pricing;

use App\Models\CourtRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ganti tarif court mulai tanggal tertentu. Mengikuti fn_set_court_rates (patch 9 v6, bagian 14).
 * Belum menghitung ulang sesi: tabel sesi belum ada.
 */
class CourtRateService
{
    /**
     * @param  'rental'|'coaching'  $appliesTo
     * @param  list<array{day_type?: string, start?: ?string, end?: ?string, price: int}>  $rows
     */
    public function replace(string $appliesTo, string $from, array $rows): int
    {
        $rates = array_map(fn (array $row) => $appliesTo === 'coaching'
            ? ['day_type' => 'any', 'start' => null, 'end' => null, 'price' => (int) $row['price']]
            : ['day_type' => $row['day_type'] ?? 'any', 'start' => $row['start'], 'end' => $row['end'], 'price' => (int) $row['price']], $rows);

        $this->assertConsistent($appliesTo, $rates);

        $prices = array_column($rates, 'price');
        $lowest = min($prices);
        $tiered = count(array_unique($prices)) > 1;
        $dayLabel = ['any' => '', 'weekday' => ' (Sen-Jum)', 'weekend' => ' (Sab-Min)'];

        DB::transaction(function () use ($appliesTo, $from, $rates, $lowest, $tiered, $dayLabel) {
            // Tarif yang dijadwalkan mulai >= $from diganti; tarif lama ditutup sehari sebelumnya.
            CourtRate::where('applies_to', $appliesTo)->where('valid_from', '>=', $from)->delete();
            CourtRate::where('applies_to', $appliesTo)
                ->where('valid_from', '<', $from)
                ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $from))
                ->update(['valid_to' => Carbon::parse($from)->subDay()->toDateString()]);

            foreach ($rates as $rate) {
                CourtRate::create([
                    'applies_to' => $appliesTo,
                    'day_type' => $rate['day_type'],
                    'band' => $rate['start'] === null ? 'flat' : ($rate['price'] === $lowest && $tiered ? 'off_peak' : 'peak'),
                    'start_time' => $rate['start'] === null ? null : $rate['start'].':00',
                    'end_time' => $rate['end'] === null ? null : $rate['end'].':00',
                    'price_per_hour' => $rate['price'],
                    'valid_from' => $from,
                    'note' => $appliesTo === 'coaching'
                        ? 'Court di sesi coaching, flat per jam'
                        : 'Sewa '.str_replace(':', '.', $rate['start'].'-'.$rate['end']).$dayLabel[$rate['day_type']],
                ]);
            }
        });

        return count($rates);
    }

    /** @param list<array{day_type: string, start: ?string, end: ?string, price: int}> $rates */
    private function assertConsistent(string $appliesTo, array $rates): void
    {
        if ($appliesTo === 'coaching') {
            if (count($rates) > 1) {
                throw ValidationException::withMessages(['p_rows' => __('desk.rates.coaching_single')]);
            }

            return;
        }

        foreach ($rates as $i => $a) {
            if ($a['end'] <= $a['start']) {
                throw ValidationException::withMessages(['p_rows' => __('desk.rates.end_before_start')]);
            }

            foreach (array_slice($rates, $i + 1) as $b) {
                $sameDays = $a['day_type'] === $b['day_type'] || $a['day_type'] === 'any' || $b['day_type'] === 'any';

                if ($sameDays && $a['start'] < $b['end'] && $b['start'] < $a['end']) {
                    throw ValidationException::withMessages(['p_rows' => __('desk.rates.overlap')]);
                }
            }
        }
    }
}
