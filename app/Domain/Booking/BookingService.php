<?php

namespace App\Domain\Booking;

use App\Domain\Billing\BillingService;
use App\Domain\Pricing\QuoteService;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\ClassType;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PaymentAllocation;
use App\Models\StaffMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan jadwal lewat sini. MySQL tidak punya exclusion constraint, jadi bentrok dicegah
 * dengan mengunci baris court dan coach lebih dulu di dalam transaksi (BR-23 s.d. BR-25).
 */
class BookingService
{
    // BR-26: tanpa i, l, o, 0, 1.
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private QuoteService $quotes, private CustomerService $customers, private BillingService $billing) {}

    /**
     * @param  array<string, mixed>  $data  sudah divalidasi controller
     * @return array{booking: Booking, session_ids: list<string>}
     */
    public function create(array $data, string $createdBy): array
    {
        $class = ClassType::where('is_active', true)->findOrFail($data['class_type_id']);
        $rental = $class->category === 'rental';
        $coachId = $rental ? null : ($data['coach_id'] ?? null);

        if ($class->uses_coach && ! $rental && $coachId === null) {
            $this->fail('coach_id', 'coach_required');
        }

        $courtIds = array_values(array_unique(array_filter($data['court_ids'] ?? [])));

        if ($courtIds === [] && $class->category !== 'academy') {
            $this->fail('court_ids', 'court_required');
        }

        // BR-20: hanya sewa yang boleh beberapa court sekaligus.
        if (! $rental && count($courtIds) > 1) {
            $this->fail('court_ids', 'one_court');
        }

        $courtIds = $courtIds === [] ? [null] : $courtIds;
        $weeks = (int) ($data['repeat_weeks'] ?? 1);
        $dates = array_map(fn (int $week) => Carbon::parse($data['date'])->addWeeks($week)->toDateString(), range(0, $weeks - 1));

        return DB::transaction(function () use ($data, $createdBy, $class, $rental, $coachId, $courtIds, $dates) {
            $this->lock($courtIds, $coachId);

            foreach ($dates as $date) {
                foreach ($courtIds as $courtId) {
                    $this->assertFree($date, $data['start'], $data['end'], $courtId, $coachId);
                }
            }

            $customer = isset($data['customer_id'])
                ? Customer::findOrFail($data['customer_id'])
                : $this->customers->findOrCreate($data['customer_name'], $data['phone'] ?? null);

            if ($customer->phone === null && ! empty($data['phone'])) {
                $customer->update(['phone' => CustomerService::normalizePhone($data['phone'])]);
            }

            $participants = $rental ? [] : array_values(array_unique([$customer->id, ...($data['participant_ids'] ?? [])]));
            $count = $rental ? 1 : max((int) ($data['participant_count'] ?? 1), count($participants));

            $package = empty($data['package_id']) ? null : $this->usablePackage($data['package_id'], $customer->id, $class, $dates, count($dates) * count($courtIds));

            $booking = Booking::create([
                'code' => $this->newCode(),
                'customer_id' => $customer->id,
                'class_type_id' => $class->id,
                'channel' => $data['channel'] ?? 'direct',
                'pricing_scheme' => $data['scheme'] ?? 'standard',
                'discount_reason_id' => $data['discount_reason_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'rule_id' => $data['rule_id'] ?? null,
                'created_by' => $createdBy,
            ]);

            $ids = [];

            foreach ($dates as $date) {
                foreach ($courtIds as $courtId) {
                    $quote = $this->quotes->quote(
                        $class, $date, $data['start'], $data['end'], $count, $coachId, (bool) ($data['use_ballboy'] ?? false),
                        $booking->pricing_scheme === 'owner',
                        isset($data['court_pct']) ? (float) $data['court_pct'] : null,
                        $package ? 100.0 : (isset($data['coaching_pct']) ? (float) $data['coaching_pct'] : null),
                    );
                    $session = $booking->sessions()->create($this->priceColumns($quote) + [
                        'package_id' => $package?->id,
                        'session_date' => $date,
                        'start_time' => $data['start'].':00',
                        'end_time' => $data['end'].':00',
                        'court_id' => $courtId,
                        'coach_id' => $coachId,
                        'needs_ballboy' => (bool) ($data['use_ballboy'] ?? false),
                        'status' => SessionStatus::Scheduled,
                        'participant_count' => $count,
                    ]);
                    $session->participants()->sync($participants);
                    $ids[] = $session->id;
                }
            }

            return ['booking' => $booking, 'session_ids' => $ids];
        });
    }

    /**
     * Koreksi sesi (fn_update_session). Harga dihitung ulang hanya bila sesuatu yang memengaruhi harga
     * berubah, supaya perubahan tarif tidak mengubah transaksi lama (BR-39). Diskon yang ada dipertahankan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(BookingSession $session, array $data, bool $preview): array
    {
        return DB::transaction(function () use ($session, $data, $preview) {
            $booking = $session->booking;
            $class = isset($data['class_id']) ? ClassType::findOrFail($data['class_id']) : $booking->classType;
            $rental = $class->category === 'rental';

            $next = [
                'session_date' => $data['date'] ?? $session->session_date,
                'start_time' => isset($data['start']) ? $data['start'].':00' : $session->start_time,
                'end_time' => isset($data['end']) ? $data['end'].':00' : $session->end_time,
                'court_id' => array_key_exists('court_id', $data) ? ($data['court_id'] ?: null) : $session->court_id,
                'coach_id' => $rental ? null : (array_key_exists('coach_id', $data) ? ($data['coach_id'] ?: null) : $session->coach_id),
                'participant_count' => $rental ? 1 : (int) ($data['participants'] ?? $session->participant_count),
            ];

            if ($next['end_time'] <= $next['start_time']) {
                $this->fail('p_end', 'end_before_start');
            }

            $repriced = $class->id !== $booking->class_type_id
                || collect($next)->contains(fn ($value, $key) => (string) $value !== (string) $session->getAttribute($key));

            // Kelas bukan coaching tidak memakai paket; kuotanya kembali.
            $packageId = $class->category === 'coaching' ? $session->package_id : null;

            if ($packageId !== null && $next['session_date'] !== $session->session_date) {
                $expires = Package::findOrFail($packageId)->expires_on;

                if ($expires !== null && $next['session_date'] > $expires) {
                    $this->fail('p_date', 'package_expired');
                }
            }

            $next['package_id'] = $packageId;

            if ($repriced) {
                $owner = $booking->pricing_scheme === 'owner';
                $quote = $this->quotes->quote(
                    $class, $next['session_date'], $next['start_time'], $next['end_time'], $next['participant_count'], $next['coach_id'],
                    $session->needs_ballboy, $owner,
                    $owner ? null : $session->court_discount_pct,
                    $packageId ? 100.0 : ($owner || $session->package_id ? null : $session->coaching_discount_pct),
                );
                $next += $this->priceColumns($quote);
                $next['ballboy_commission'] = $this->quotes->ballboyCommission($session->ballboy_id, $next['start_time'], $next['end_time']);
            }

            $old = $session->court_fee_net + $session->coaching_fee_net + $session->addon_total;
            $session->fill($next);

            if ($preview) {
                $total = $session->court_fee_net + $session->coaching_fee_net + $session->addon_total;
                $session->discardChanges();
                $count = $next['participant_count'];

                return ['ok' => true, 'old_total' => $old, 'total' => $total, 'participants' => $count, 'per_person' => $count > 1 ? (int) round($total / $count) : null];
            }

            if ($session->status->occupiesSlot()) {
                $this->lock([$session->court_id], $session->coach_id);
                $this->assertFree($session->session_date, substr($session->start_time, 0, 5), substr($session->end_time, 0, 5), $session->court_id, $session->coach_id, $session->id);
            }

            if ($class->id !== $booking->class_type_id) {
                // Booking berisi beberapa sesi: sesi ini pindah ke booking baru supaya yang lain tetap.
                if ($booking->sessions()->count() > 1) {
                    $copy = $booking->replicate(['code']);
                    $copy->fill(['code' => $this->newCode(), 'class_type_id' => $class->id])->save();
                    $session->booking_id = $copy->id;
                } else {
                    $booking->update(['class_type_id' => $class->id]);
                }
            }

            if (array_key_exists('notes', $data)) {
                $session->notes = $data['notes'] ?: null;
            }

            $session->save();
            // Baris invoice yang memuat sesi ini ikut diperbarui.
            $this->billing->reprice($session);

            return ['ok' => true];
        });
    }

    public function setStatus(BookingSession $session, SessionStatus $status, string $note = 'Sesi tidak ditagih:'): void
    {
        DB::transaction(function () use ($session, $status, $note) {
            // Mengaktifkan lagi sesi batal harus lolos cek bentrok.
            if ($status->occupiesSlot() && ! $session->status->occupiesSlot()) {
                $this->lock([$session->court_id], $session->coach_id);
                $this->assertFree($session->session_date, substr($session->start_time, 0, 5), substr($session->end_time, 0, 5), $session->court_id, $session->coach_id, $session->id);
            }

            // Mengaktifkan lagi sesi yang kuotanya sudah dikembalikan butuh sisa kuota.
            if ($session->package_id !== null && Package::consumes($status) && ! Package::consumes($session->status)
                && Package::whereKey($session->package_id)->lockForUpdate()->firstOrFail()->remaining() < 1) {
                $this->fail('status', 'package_empty');
            }

            $session->update(['status' => $status]);

            // Sesi yang tidak lagi ditagih: uang yang sudah masuk menjadi saldo customer.
            if (! $status->occupiesSlot()) {
                $this->billing->release($session, $note);
            }
        });
    }

    public function setBallboy(BookingSession $session, ?string $ballboyId): void
    {
        $session->update([
            'ballboy_id' => $ballboyId,
            'ballboy_commission' => $this->quotes->ballboyCommission($ballboyId, $session->start_time, $session->end_time),
        ]);
    }

    /**
     * @param  list<string>  $ids
     * @return array{deleted: int, credit: int}
     */
    public function delete(array $ids): array
    {
        return DB::transaction(function () use ($ids) {
            $sessions = BookingSession::with('booking')->whereKey($ids)->get();
            $credit = 0;

            foreach ($sessions as $session) {
                Customer::whereKey($session->booking->customer_id)->lockForUpdate()->get();
                $credit += $this->billing->detach($session);
                $session->delete();
            }

            return ['deleted' => $sessions->count(), 'credit' => $credit];
        });
    }

    /**
     * Paket hanya untuk coaching, milik customer booking itu, belum kedaluwarsa di tanggal sesi, dan kuotanya cukup (D-050).
     * Barisnya dikunci supaya dua booking bersamaan tidak memakai kuota yang sama.
     *
     * @param  list<string>  $dates
     */
    private function usablePackage(string $id, string $customerId, ClassType $class, array $dates, int $needed): Package
    {
        $package = Package::whereKey($id)->lockForUpdate()->firstOrFail();

        if ($class->category !== 'coaching') {
            $this->fail('package_id', 'package_coaching_only');
        }

        if ($package->customer_id !== $customerId) {
            $this->fail('package_id', 'package_owner');
        }

        if ($package->expires_on !== null && max($dates) > $package->expires_on) {
            $this->fail('package_id', 'package_expired');
        }

        if ($package->remaining() < $needed) {
            $this->fail('package_id', 'package_empty');
        }

        return $package;
    }

    /**
     * Sesudah tarif court berubah: hitung ulang biaya court sesi mulai $from yang belum ada uang masuk.
     * Harga coaching, diskon, dan komisi tidak disentuh.
     *
     * @param  'rental'|'coaching'  $category
     */
    public function requoteCourt(string $category, string $from): int
    {
        return DB::transaction(function () use ($category, $from) {
            $sessions = BookingSession::with('booking.classType')
                ->where('session_date', '>=', $from)
                ->whereIn('status', SessionStatus::occupying())
                ->whereHas('booking.classType', fn ($query) => $query->where('category', $category))
                ->get();
            Customer::whereKey($sessions->pluck('booking.customer_id')->unique())->lockForUpdate()->get();
            $paid = PaymentAllocation::whereIn('session_id', $sessions->modelKeys())->pluck('session_id')->flip();
            $changed = 0;

            foreach ($sessions->reject(fn (BookingSession $session) => $paid->has($session->id)) as $session) {
                $owner = $session->booking->pricing_scheme === 'owner';
                $quote = $this->quotes->quote(
                    $session->booking->classType, $session->session_date, $session->start_time, $session->end_time,
                    $session->participant_count, $session->coach_id, $session->needs_ballboy, $owner,
                    $owner ? null : $session->court_discount_pct,
                );
                $session->fill(array_intersect_key($quote, array_flip(['court_fee_list', 'court_fee_net'])));

                if ($session->isDirty()) {
                    $session->save();
                    $this->billing->reprice($session);
                    $changed++;
                }
            }

            return $changed;
        });
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('desk.booking.'.$key)]);
    }

    /** @param list<?string> $courtIds */
    private function lock(array $courtIds, ?string $coachId): void
    {
        Court::whereKey(array_filter($courtIds))->orderBy('id')->lockForUpdate()->get();

        if ($coachId !== null) {
            StaffMember::whereKey($coachId)->lockForUpdate()->get();
        }
    }

    /** BR-03: off-court tidak dicek court, tetapi coach tetap dicek. */
    private function assertFree(string $date, string $start, string $end, ?string $courtId, ?string $coachId, ?string $exceptId = null): void
    {
        if ($courtId === null && $coachId === null) {
            return;
        }

        $hit = BookingSession::where('session_date', $date)
            ->whereIn('status', SessionStatus::occupying())
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where('start_time', '<', $end.':00')
            ->where('end_time', '>', $start.':00')
            ->where(function ($query) use ($courtId, $coachId) {
                $query->when($courtId, fn ($q) => $q->orWhere('court_id', $courtId))
                    ->when($coachId, fn ($q) => $q->orWhere('coach_id', $coachId));
            })
            ->first();

        if ($hit === null) {
            return;
        }

        $who = $courtId !== null && $hit->court_id === $courtId ? Court::find($courtId)?->name : StaffMember::find($coachId)?->name;

        throw ValidationException::withMessages(['p_start' => __('desk.booking.conflict', [
            'who' => $who,
            'from' => substr($hit->start_time, 0, 5),
            'to' => substr($hit->end_time, 0, 5),
            'date' => Carbon::parse($date)->format('d/m'),
        ])]);
    }

    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private function priceColumns(array $quote): array
    {
        return collect($quote)->only([
            'court_fee_list', 'coaching_fee_list', 'court_discount_pct', 'coaching_discount_pct',
            'court_fee_net', 'coaching_fee_net', 'addon_total', 'coach_commission',
        ])->all();
    }

    private function newCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 8; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
