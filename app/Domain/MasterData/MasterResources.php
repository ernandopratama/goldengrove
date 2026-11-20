<?php

namespace App\Domain\MasterData;

use App\Domain\MasterData\Models\ClassType;
use App\Domain\MasterData\Models\Coach;
use App\Domain\MasterData\Models\CoachRate;
use App\Domain\MasterData\Models\Court;
use App\Domain\MasterData\Models\CourtRate;
use App\Domain\MasterData\Models\Package;
use App\Domain\MasterData\Models\PaymentMethod;
use App\Domain\MasterData\Models\PeakHour;
use App\Domain\MasterData\Models\Staff;

/**
 * Definisi master data M03 yang dikelola lewat satu CRUD generik (FR-07, FR-09, FR-10, FR-14 bagian metode bayar).
 *
 * Field: type = text|textarea|number|checkbox|select|color|phone. `unique` = nama unik di tabel.
 * `sensitive` = nilai tidak ditulis ke activity log (SR-20). `list` = tampil di daftar.
 * Master bertanggal berlaku (tarif, peak hour, paket, diskon, komisi) belum ada di sini.
 */
final class MasterResources
{
    /** @return array<string, array{model: class-string, order: string, fields: list<array<string, mixed>>}> */
    public static function all(): array
    {
        return [
            'courts' => [
                'model' => Court::class,
                'order' => 'sort_order',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 50, 'required' => true, 'unique' => true, 'list' => true],
                    ['name' => 'is_off_court', 'type' => 'checkbox', 'list' => true],
                    ['name' => 'color', 'type' => 'color'],
                    ['name' => 'sort_order', 'type' => 'number', 'min' => 0, 'max' => 32767, 'required' => true],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'class-types' => [
                'model' => ClassType::class,
                'order' => 'id',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 100, 'required' => true, 'unique' => true, 'list' => true],
                    ['name' => 'category', 'type' => 'select', 'options' => ['court_rental', 'coaching', 'academy'], 'required' => true, 'list' => true],
                    ['name' => 'max_participants', 'type' => 'number', 'min' => 1, 'max' => 4, 'required' => true, 'list' => true],
                    ['name' => 'default_duration_minutes', 'type' => 'number', 'min' => 15, 'max' => 480, 'required' => true],
                    ['name' => 'price_per_participant', 'type' => 'number', 'min' => 0, 'max' => 100000000, 'required' => true, 'list' => true, 'money' => true],
                    ['name' => 'uses_fixed_price', 'type' => 'checkbox'],
                    ['name' => 'description', 'type' => 'textarea', 'max' => 2000],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'coaches' => [
                'model' => Coach::class,
                'order' => 'name',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 100, 'required' => true, 'unique' => true, 'list' => true],
                    ['name' => 'role_title', 'type' => 'text', 'max' => 100, 'list' => true],
                    ['name' => 'whatsapp', 'type' => 'phone', 'sensitive' => true],
                    ['name' => 'certification', 'type' => 'text', 'max' => 190],
                    ['name' => 'specialization', 'type' => 'text', 'max' => 190],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'staff' => [
                'model' => Staff::class,
                'order' => 'name',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 100, 'required' => true, 'list' => true],
                    ['name' => 'type', 'type' => 'select', 'options' => ['ball_boy'], 'required' => true, 'list' => true],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'court-rates' => [
                'model' => CourtRate::class,
                'order' => 'effective_from',
                'order_desc' => true,
                'title' => fn ($i) => __('master.options.'.$i->day_type).' · '.__('master.options.'.$i->period).' · '.$i->effective_from,
                'fields' => [
                    ['name' => 'day_type', 'type' => 'select', 'options' => ['weekday', 'weekend'], 'required' => true, 'list' => true],
                    ['name' => 'period', 'type' => 'select', 'options' => ['peak', 'off_peak'], 'required' => true, 'list' => true],
                    ['name' => 'effective_from', 'type' => 'date', 'required' => true, 'unique_with' => ['day_type', 'period']],
                    ['name' => 'price_per_hour', 'type' => 'number', 'min' => 0, 'max' => 100000000, 'required' => true, 'list' => true, 'money' => true],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'packages' => [
                'model' => Package::class,
                'order' => 'id',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 100, 'required' => true, 'unique' => true, 'list' => true],
                    ['name' => 'type', 'type' => 'select', 'options' => ['coaching'], 'required' => true],
                    ['name' => 'session_quota', 'type' => 'number', 'min' => 1, 'max' => 1000, 'list' => true],
                    ['name' => 'discount_rate', 'type' => 'percent', 'required' => true, 'list' => true],
                    ['name' => 'validity_days', 'type' => 'number', 'min' => 1, 'max' => 3650],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'coach-rates' => [
                'model' => CoachRate::class,
                'order' => 'effective_from',
                'order_desc' => true,
                'title' => fn ($i) => ($i->coach?->name ?? '–').' · '.__('master.participants_count', ['n' => $i->participants]).' · '.$i->effective_from,
                'fields' => [
                    ['name' => 'coach_id', 'type' => 'relation', 'options_from' => Coach::class, 'required' => true],
                    ['name' => 'participants', 'type' => 'number', 'min' => 1, 'max' => 4, 'required' => true, 'list' => true],
                    ['name' => 'price_per_participant_per_hour', 'type' => 'number', 'min' => 0, 'max' => 100000000, 'required' => true, 'list' => true, 'money' => true],
                    ['name' => 'effective_from', 'type' => 'date', 'required' => true, 'unique_with' => ['coach_id', 'participants']],
                ],
            ],
            'peak-hours' => [
                'model' => PeakHour::class,
                'order' => 'day_of_week',
                'title' => fn ($i) => __('master.options.'.$i->day_of_week).' · '.($i->start_time ? substr($i->start_time, 0, 5).'–'.substr($i->end_time, 0, 5) : __('master.no_peak')),
                // Jam mulai dan selesai diisi keduanya atau dikosongkan keduanya (kosong = tidak ada peak); mulai < selesai (BR-31).
                'check' => function (array $d): ?array {
                    $start = $d['start_time'] ?? null;
                    $end = $d['end_time'] ?? null;
                    if (($start === null) !== ($end === null)) {
                        return ['end_time' => 'master.peak_both'];
                    }

                    return $start !== null && $start >= $end ? ['end_time' => 'master.peak_order'] : null;
                },
                'fields' => [
                    ['name' => 'day_of_week', 'type' => 'select', 'options' => ['1', '2', '3', '4', '5', '6', '7'], 'required' => true, 'unique' => true],
                    ['name' => 'start_time', 'type' => 'time'],
                    ['name' => 'end_time', 'type' => 'time'],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
            'payment-methods' => [
                'model' => PaymentMethod::class,
                'order' => 'id',
                'fields' => [
                    ['name' => 'name', 'type' => 'text', 'max' => 50, 'required' => true, 'unique' => true, 'list' => true],
                    ['name' => 'is_channel', 'type' => 'checkbox', 'list' => true],
                    ['name' => 'is_active', 'type' => 'checkbox'],
                ],
            ],
        ];
    }

    /** @return array{model: class-string, order: string, fields: list<array<string, mixed>>} */
    public static function find(string $key): array
    {
        return self::all()[$key] ?? abort(404);
    }
}
