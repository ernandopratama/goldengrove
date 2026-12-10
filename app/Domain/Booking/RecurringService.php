<?php

namespace App\Domain\Booking;

use App\Models\Booking;
use App\Models\ClassType;
use App\Models\Customer;
use App\Models\RecurringRule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Booking berulang v6: satu booking per tanggal, dibuat lewat BookingService supaya cek bentroknya sama. */
class RecurringService
{
    public function __construct(private BookingService $bookings, private CustomerService $customers) {}

    /**
     * @param  array<string, mixed>  $data  sudah divalidasi controller
     * @return array{created: int, until: string, conflicts: list<string>}
     */
    public function create(array $data, string $createdBy): array
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $class = ClassType::where('is_active', true)->findOrFail($data['class_type_id']);
            $rental = $class->category === 'rental';
            $customer = isset($data['customer_id'])
                ? Customer::findOrFail($data['customer_id'])
                : $this->customers->findOrCreate($data['customer_name'], $data['phone'] ?? null);
            $from = $data['valid_from'] ?? today()->toDateString();
            $to = $data['valid_to'] ?? null;

            $rule = RecurringRule::create([
                'customer_id' => $customer->id,
                'class_type_id' => $class->id,
                'coach_id' => $rental ? null : ($data['coach_id'] ?? null),
                'court_id' => $data['court_id'] ?? null,
                'weekday' => $data['weekday'],
                'start_time' => $data['start'].':00',
                'end_time' => $data['end'].':00',
                'participants' => $rental ? [] : [$customer->id],
                'participant_count' => $rental ? 1 : (int) ($data['participant_count'] ?? 1),
                'use_ballboy' => (bool) ($data['use_ballboy'] ?? false),
                'valid_from' => $from,
                'valid_to' => $to,
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            // Dibuat empat minggu ke depan, atau sampai tanggal selesai bila lebih dekat.
            $until = Carbon::parse($from)->addDays(27)->toDateString();
            $until = $to !== null && $to < $until ? $to : $until;

            return $this->generate($rule, $from, $until, $createdBy) + ['until' => $until];
        });
    }

    /** @return array{created: int, conflicts: list<string>} */
    public function generate(RecurringRule $rule, string $from, string $until, string $createdBy): array
    {
        return DB::transaction(function () use ($rule, $from, $until, $createdBy) {
            $rule = RecurringRule::lockForUpdate()->findOrFail($rule->id);
            $end = $rule->valid_to !== null && $rule->valid_to < $until ? $rule->valid_to : $until;
            $date = Carbon::parse(max($from, $rule->valid_from));
            $date->addDays(($rule->weekday - $date->dayOfWeekIso + 7) % 7);
            $created = 0;
            $conflicts = [];

            for (; $date->toDateString() <= $end; $date->addWeek()) {
                // Tanggal yang sudah pernah dibuat (termasuk yang batal atau dihapus) tidak dibuat lagi.
                $exists = Booking::where('rule_id', $rule->id)
                    ->whereHas('sessions', fn ($query) => $query->withTrashed()->where('session_date', $date->toDateString()))
                    ->exists();

                if ($exists) {
                    continue;
                }

                try {
                    $this->bookings->create([
                        'rule_id' => $rule->id,
                        'class_type_id' => $rule->class_type_id,
                        'customer_id' => $rule->customer_id,
                        'participant_ids' => $rule->participants,
                        'participant_count' => $rule->participant_count,
                        'date' => $date->toDateString(),
                        'start' => substr($rule->start_time, 0, 5),
                        'end' => substr($rule->end_time, 0, 5),
                        'court_ids' => $rule->court_id === null ? [] : [$rule->court_id],
                        'coach_id' => $rule->coach_id,
                        'use_ballboy' => $rule->use_ballboy,
                    ], $createdBy);
                    $created++;
                } catch (ValidationException $e) {
                    // Hanya bentrok jadwal yang dilewati; isian yang salah tetap menggagalkan semuanya.
                    if (! array_key_exists('p_start', $e->errors())) {
                        throw $e;
                    }

                    $conflicts[] = $date->locale('id')->translatedFormat('j M');
                }
            }

            $rule->increment('conflicts', count($conflicts));

            return ['created' => $created, 'conflicts' => $conflicts];
        });
    }

    /** Hentikan: sesi terjadwal sesudah tanggal itu dibatalkan. */
    public function stop(RecurringRule $rule, string $until): int
    {
        return DB::transaction(function () use ($rule, $until) {
            $rule->update(['valid_to' => $until, 'active' => false]);
            $cancelled = 0;

            foreach (Booking::where('rule_id', $rule->id)->with('sessions.booking')->get() as $booking) {
                foreach ($booking->sessions as $session) {
                    if ($session->status === SessionStatus::Scheduled && $session->session_date > $until) {
                        $this->bookings->setStatus($session, SessionStatus::Cancelled, 'Jadwal berulang dihentikan:');
                        $cancelled++;
                    }
                }
            }

            return $cancelled;
        });
    }
}
