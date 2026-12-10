<?php

namespace App\Domain\Pricing;

use App\Models\BusinessSetting;
use App\Models\ClassPrice;
use App\Models\ClassType;
use App\Models\CourtRate;
use App\Models\StaffMember;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Harga satu sesi. Pengganti fn_quote_session v6, yang sumber SQL-nya tidak tersedia (OQ-39):
 * rumus diambil dari BR-30, BR-34, BR-35, BR-37 dan perilaku layar v6, dan BELUM diverifikasi
 * dengan tim v6. Semua angka (tarif, harga, komisi, biaya ball boy) berasal dari data master.
 */
class QuoteService
{
    /**
     * @return array{court_fee_list: int, coaching_fee_list: int, court_discount_pct: float, coaching_discount_pct: float,
     *     court_fee_net: int, coaching_fee_net: int, addon_total: int, total: int, coach_commission: int, hours: float}
     */
    public function quote(
        ClassType $class,
        string $date,
        string $start,
        string $end,
        int $participants,
        ?string $coachId,
        bool $useBallboy,
        bool $ownerScheme = false,
        ?float $courtPct = null,
        ?float $coachingPct = null,
    ): array {
        $minutes = self::minutes($end) - self::minutes($start);

        if ($minutes <= 0) {
            $this->fail('p_end', 'end_before_start');
        }

        $hours = $minutes / 60;
        $participants = max(1, $participants);
        $court = 0.0;
        $coaching = 0.0;
        $commission = 0.0;

        if ($class->category === 'rental') {
            $court = $this->courtFee('rental', $date, $start, $end);
        } elseif ($class->category === 'coaching') {
            $coach = $coachId === null ? null : StaffMember::find($coachId);
            $price = $this->pricePerParticipant($class, $date, $coachId);
            $coaching = match (true) {
                $class->allow_coach_flat_price && (bool) $coach?->flat_session_price => (float) $coach->flat_session_price,
                $class->price_basis === 'per_person_hour' => $price * $participants * $hours,
                default => $price * $participants,
            };
            $court = $class->court_included ? 0.0 : $this->courtFee('coaching', $date, $start, $end);
            $percent = $this->setting($coach?->role === 'head_coach' ? 'commission_pct_head_coach' : 'commission_pct_coach');
            $commission = $coaching * $percent / 100;
        } elseif ($coachId !== null) {
            // Academy ditagih lewat paket bulanan (BR-12): sesinya tidak punya harga.
            $commission = $this->setting('commission_academy_per_hour') * $hours;
        }

        $court = (int) round($court);
        $coaching = (int) round($coaching);
        $commission = (int) round($commission);

        // Skema owner: court gratis, coaching sebesar komisi coach.
        if ($ownerScheme) {
            $courtPct ??= 100.0;
            $coachingPct ??= $coaching > 0 ? round((1 - $commission / $coaching) * 100, 2) : 0.0;
        }

        $courtPct = min(100.0, max(0.0, $courtPct ?? 0.0));
        $coachingPct = min(100.0, max(0.0, $coachingPct ?? 0.0));
        $courtNet = (int) round($court * (1 - $courtPct / 100));
        $coachingNet = (int) round($coaching * (1 - $coachingPct / 100));
        $addon = $useBallboy ? (int) round($this->setting('ballboy_fee_per_hour') * $hours) : 0;

        return [
            'court_fee_list' => $court,
            'coaching_fee_list' => $coaching,
            'court_discount_pct' => $courtPct,
            'coaching_discount_pct' => $coachingPct,
            'court_fee_net' => $courtNet,
            'coaching_fee_net' => $coachingNet,
            'addon_total' => $addon,
            'total' => $courtNet + $coachingNet + $addon,
            'coach_commission' => $commission,
            'hours' => $hours,
        ];
    }

    /** BR-37 / BR-81: komisi hanya bila petugas sudah ditunjuk. */
    public function ballboyCommission(?string $ballboyId, string $start, string $end): int
    {
        if ($ballboyId === null) {
            return 0;
        }

        return (int) round($this->setting('ballboy_commission_per_hour') * (self::minutes($end) - self::minutes($start)) / 60);
    }

    /** BR-30: tarif per jam, dihitung per setengah jam supaya sesi yang melewati batas jam tarif tetap benar. */
    private function courtFee(string $appliesTo, string $date, string $start, string $end): float
    {
        $dayType = Carbon::parse($date)->isWeekend() ? 'weekend' : 'weekday';
        $rates = CourtRate::where('applies_to', $appliesTo)
            ->whereIn('day_type', ['any', $dayType])
            ->where('valid_from', '<=', $date)
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->orderByDesc('valid_from')
            ->get();
        $fee = 0.0;

        for ($minute = self::minutes($start); $minute < self::minutes($end); $minute += 30) {
            $rate = $rates->first(fn (CourtRate $rate) => $rate->start_time === null
                || (self::minutes($rate->start_time) <= $minute && self::minutes($rate->end_time) > $minute));

            if ($rate === null) {
                $this->fail('p_start', 'no_court_rate');
            }

            $fee += $rate->price_per_hour * min(30, self::minutes($end) - $minute) / 60;
        }

        return $fee;
    }

    /** BR-34: harga khusus coach didahulukan, lalu harga kelas; tanggal berlaku terbaru. */
    private function pricePerParticipant(ClassType $class, string $date, ?string $coachId): int
    {
        $price = ClassPrice::where('class_type_id', $class->id)
            ->where(fn ($query) => $query->whereNull('coach_id')->orWhere('coach_id', $coachId))
            ->where('valid_from', '<=', $date)
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->orderByRaw('coach_id is null')
            ->orderByDesc('valid_from')
            ->first();

        if ($price === null) {
            $this->fail('p_class', 'no_class_price');
        }

        return $price->price_per_participant;
    }

    private function setting(string $key): float
    {
        return (float) (BusinessSetting::find($key)->value ?? 0);
    }

    private static function minutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('desk.booking.'.$key)]);
    }
}
