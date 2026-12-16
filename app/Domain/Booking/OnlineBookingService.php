<?php

namespace App\Domain\Booking;

use App\Domain\Billing\BillingService;
use App\Domain\Billing\MidtransGateway;
use App\Domain\Pricing\QuoteService;
use App\Models\BookingSession;
use App\Models\ClassType;
use App\Models\Court;
use App\Models\OnlineOrder;
use App\Models\PaymentAllocation;
use App\Models\StaffMember;
use App\Support\ImageData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Booking oleh pelanggan sendiri (D-052). Booking-nya dibuat lewat BookingService supaya cek bentrok dan harganya sama
 * dengan input staf; di sini hanya aturan publik, penahanan slot, dan pembayaran.
 */
class OnlineBookingService
{
    private const ACTOR = 'Online';

    public function __construct(
        private BookingService $bookings,
        private BillingService $billing,
        private QuoteService $quotes,
        private CustomerService $customers,
        private MidtransGateway $midtrans,
    ) {}

    /** Kelas yang boleh dipesan sendiri: sewa court dan coaching. Academy tetap lewat staf. */
    public function classes()
    {
        return ClassType::where('is_active', true)->whereIn('category', ['rental', 'coaching'])->orderByRaw("category <> 'rental'")->orderBy('max_participants')->get();
    }

    /**
     * Jam mulai yang masih bisa dipesan, dengan court yang kosong dan harga totalnya.
     *
     * @return list<array{start: string, courts: list<string>, total: int}>
     */
    public function slots(ClassType $class, string $date, int $minutes, ?string $coachId, int $participants): array
    {
        $this->assertDay($date);
        $courts = Court::where('is_active', true)->orderBy('sort_order')->pluck('id');
        $busy = BookingSession::where('session_date', $date)->whereIn('status', SessionStatus::occupying())->get();
        $slots = [];
        $close = QuoteService::minutes(config('booking.close'));

        for ($from = QuoteService::minutes(config('booking.open')); $from + $minutes <= $close; $from += 30) {
            [$start, $end] = [self::clock($from), self::clock($from + $minutes)];

            if ($date === today()->toDateString() && $start <= now()->format('H:i')) {
                continue;
            }

            $taken = $busy->filter(fn (BookingSession $s) => substr($s->start_time, 0, 5) < $end && substr($s->end_time, 0, 5) > $start);

            if ($coachId !== null && $taken->contains('coach_id', $coachId)) {
                continue;
            }

            $free = $courts->diff($taken->pluck('court_id'))->values()->all();

            if ($free === []) {
                continue;
            }

            try {
                $total = $this->quotes->quote($class, $date, $start, $end, $participants, $coachId, false)['total'];
            } catch (ValidationException) {
                continue; // jam tanpa tarif tidak dijual
            }

            if ($total > 0) {
                $slots[] = ['start' => $start, 'courts' => $free, 'total' => $total];
            }
        }

        return $slots;
    }

    /** @param array<string, mixed> $data sudah divalidasi controller */
    public function create(array $data): OnlineOrder
    {
        $this->expire();
        $class = $this->classes()->firstWhere('id', $data['class']) ?? $this->fail('class', 'class');
        $rental = $class->category === 'rental';
        $coachId = $rental ? null : ($data['coach'] ?? null);
        $participants = $rental ? 1 : (int) $data['participants'];
        $minutes = (int) $data['minutes'];

        if ($coachId !== null && ! StaffMember::where('is_active', true)->whereIn('role', ['coach', 'head_coach'])->whereKey($coachId)->exists()) {
            $this->fail('coach', 'coach');
        }

        if ($participants > max(1, $class->max_participants)) {
            $this->fail('participants', 'participants');
        }

        if ($rental ? ($minutes < 60 || $minutes > 180 || $minutes % 30 !== 0) : $minutes !== $class->default_duration_min) {
            $this->fail('minutes', 'duration');
        }

        $slot = collect($this->slots($class, $data['date'], $minutes, $coachId, $participants))->firstWhere('start', $data['start']);

        if ($slot === null || ! in_array($data['court'], $slot['courts'], true)) {
            $this->fail('start', 'taken');
        }

        if ($data['method'] === 'midtrans' && ! $this->midtrans->enabled()) {
            $this->fail('method', 'method');
        }

        $phone = CustomerService::normalizePhone($data['phone']);
        $proof = $data['method'] === 'transfer' ? $this->storeProof((string) $data['proof']) : null;

        $order = DB::transaction(function () use ($data, $class, $coachId, $participants, $minutes, $phone, $proof) {
            $customer = $this->customers->findOrCreateByPhone($data['name'], $phone);
            // Baris customer dikunci di sini supaya dua kiriman bersamaan tidak melewati batas.
            $customer->newQuery()->whereKey($customer->id)->lockForUpdate()->get();

            if (OnlineOrder::whereIn('status', OnlineOrder::ACTIVE)->whereHas('booking.customer', fn ($q) => $q->where('phone', $phone))->count() >= config('booking.max_active_per_phone')) {
                $this->fail('phone', 'too_many');
            }

            $booking = $this->bookings->create([
                'class_type_id' => $class->id,
                'customer_id' => $customer->id,
                'participant_count' => $participants,
                'date' => $data['date'],
                'start' => $data['start'],
                'end' => self::clock(QuoteService::minutes($data['start']) + $minutes),
                'court_ids' => [$data['court']],
                'coach_id' => $coachId,
                'channel' => 'online',
                'notes' => 'Booking online',
            ], self::ACTOR)['booking'];

            return OnlineOrder::create([
                'token' => Str::random(40),
                'booking_id' => $booking->id,
                'method' => $data['method'],
                'status' => $proof === null ? 'pending' : 'review',
                'amount' => (int) $booking->sessions()->get()->sum(fn (BookingSession $s) => BillingService::sessionTotal($s)),
                'proof_path' => $proof,
                'expires_at' => now()->addHours((int) config('booking.hold_hours')),
            ]);
        });

        if ($order->method === 'midtrans') {
            // Panggilan ke luar sesudah transaksi database selesai; kalau gagal, slotnya dilepas lagi.
            try {
                $order->update(['payment_url' => $this->midtrans->createPayment($order, $data['name'], $phone, url('/').'#/reservasi/'.$order->token)]);
            } catch (\Throwable $e) {
                report($e);
                $this->release($order, 'expired');
                $this->fail('method', 'gateway');
            }
        }

        return $order;
    }

    /** Uang sudah diterima: buat invoice dan catat pembayaran. Aman dipanggil berkali-kali. */
    public function confirm(OnlineOrder $order, string $actor = self::ACTOR): void
    {
        DB::transaction(function () use ($order, $actor) {
            $order = OnlineOrder::lockForUpdate()->findOrFail($order->id);

            if ($order->status === 'paid') {
                return;
            }

            $sessions = $order->booking->sessions()->get();

            // Slot sudah dilepas atau sesinya dibatalkan: jangan dicatat lunas, uangnya harus dikembalikan.
            if (! in_array($order->status, OnlineOrder::ACTIVE, true) || $sessions->isEmpty()
                || $sessions->contains(fn (BookingSession $s) => ! $s->status->occupiesSlot())) {
                $order->update(['status' => 'refund_needed']);

                return;
            }

            $invoice = $this->billing->invoiceForBooking($order->booking, $actor);
            $due = $this->billing->outstanding($invoice);

            if ($due > 0) {
                $this->billing->recordPayment($invoice, [
                    'amount' => min($due, $order->amount), 'method' => $order->method, 'paid_at' => null,
                    'reference' => 'Online '.$order->booking->code, 'proof_path' => $order->proof_path,
                ], $actor);
            }

            $order->update(['status' => 'paid', 'decided_by' => $actor, 'decided_at' => now()]);
        });
    }

    /** Lepas slot: sesinya dihapus supaya jamnya bisa dipesan lagi. */
    public function release(OnlineOrder $order, string $status, ?string $actor = null): void
    {
        DB::transaction(function () use ($order, $status, $actor) {
            $order = OnlineOrder::lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, OnlineOrder::ACTIVE, true)) {
                return;
            }

            $ids = $order->booking->sessions()->pluck('id')->all();

            // Staf sudah mencatat uangnya sendiri: booking itu tidak boleh dihapus otomatis.
            if ($actor === null && PaymentAllocation::whereIn('session_id', $ids)->exists()) {
                $order->update(['status' => 'paid']);

                return;
            }

            $this->bookings->delete($ids);
            $order->update(['status' => $status, 'decided_by' => $actor, 'decided_at' => now()]);
        });
    }

    /** Slot yang lewat batas tahan dibuka lagi. Dipanggil sebelum jadwal dibaca atau ditulis. */
    public function expire(): void
    {
        foreach (OnlineOrder::whereIn('status', OnlineOrder::ACTIVE)->where('expires_at', '<', now())->get() as $order) {
            if ($order->method === 'transfer') {
                // Bukti sudah dikirim tetapi tidak diputuskan: admin perlu mengembalikan uangnya.
                $this->release($order, 'refund_needed');
            } elseif ($this->sync($order) === 'open') {
                $this->release($order, 'expired');
            }
        }
    }

    /**
     * Tanyakan status ke Midtrans (notifikasi bisa tidak sampai).
     *
     * @return 'done'|'open'|'unknown'
     */
    public function sync(OnlineOrder $order): string
    {
        $remote = $this->midtrans->status($order->id);

        return $remote === null ? 'unknown' : $this->apply($order, $remote);
    }

    /**
     * @param  array<string, mixed>  $remote  status atau notifikasi Midtrans
     * @return 'done'|'open'
     */
    public function apply(OnlineOrder $order, array $remote): string
    {
        $status = $remote['transaction_status'];

        if ($status === 'settlement' || ($status === 'capture' && ($remote['fraud_status'] ?? 'accept') === 'accept')) {
            abort_unless((int) round((float) $remote['gross_amount']) === $order->amount, 422);
            $this->confirm($order);

            return 'done';
        }

        if (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $this->release($order, 'expired');

            return 'done';
        }

        return 'open';
    }

    private function storeProof(string $base64): string
    {
        [$bytes, , $extension] = ImageData::decode($base64);
        // Nama dan folder sama dengan unggahan staf, supaya terbaca di laporan.
        $path = today()->format('Y/m').'/'.strtolower((string) Str::ulid()).'.'.$extension;
        Storage::disk('local')->put('payment-proofs/'.$path, $bytes);

        return $path;
    }

    private function assertDay(string $date): void
    {
        if ($date < today()->toDateString() || $date > Carbon::today()->addDays((int) config('booking.max_days_ahead'))->toDateString()) {
            $this->fail('date', 'date');
        }
    }

    private static function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function fail(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('desk.online.'.$key)]);
    }
}
