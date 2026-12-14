<?php

namespace App\Http\Controllers\Dev;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Domain\Booking\Enums\SessionStatus;
use App\Domain\Display\Enums\CourtLiveStatus;
use App\Domain\Display\TvName;
use App\Http\Controllers\Controller;
use App\Support\Demo\ApprovalFixture;
use App\Support\Demo\BookingFixture;
use App\Support\Demo\PortalFixture;
use App\Support\Demo\ScheduleFixture;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Prototipe layar Tahap C dengan data fixture palsu (D-041). Hanya GET, tidak menyimpan apa pun.
 * Semua parameter query divalidasi dengan whitelist; nilai tidak valid jatuh ke default.
 */
class ScreenPrototypeController extends Controller
{
    public function schedule(Request $request): View
    {
        $now = CarbonImmutable::now();
        $date = $this->date($request->query('date'), $now);
        $view = $request->query('view') === 'week' ? 'week' : 'day';
        $courts = ScheduleFixture::courts();
        $courtId = $this->courtId($request->query('court'), $courts);

        $days = [];
        if ($view === 'week') {
            $start = $date->startOfWeek(CarbonImmutable::MONDAY);
            for ($i = 0; $i < 7; $i++) {
                $day = $start->addDays($i);
                $days[] = ['date' => $day, 'sessions' => ScheduleFixture::sessionsFor($day, $now)];
            }
        }

        return view('dev.screens.schedule', [
            'theme' => $this->theme($request),
            'now' => $now,
            'date' => $date,
            'view' => $view,
            'courts' => $courts,
            'courtId' => $courtId,
            'sessions' => $view === 'day' ? ScheduleFixture::sessionsFor($date, $now) : [],
            'days' => $days,
            'nowMinute' => $date->isSameDay($now) ? $now->hour * 60 + $now->minute : null,
        ]);
    }

    public function bookingCreate(Request $request): View
    {
        $now = CarbonImmutable::now();
        $courts = ScheduleFixture::courts();
        $start = $request->query('start');

        return view('dev.screens.booking-create', [
            'theme' => $this->theme($request),
            'date' => $this->date($request->query('date'), $now),
            'courts' => $courts,
            'courtId' => $this->courtId($request->query('court'), $courts, null),
            'start' => is_string($start) && preg_match('/^(0[6-9]|1\d|2[01])\.(00|30)$/', $start) ? $start : null,
            'conflict' => $request->query('demo') === 'conflict',
        ]);
    }

    public function bookings(Request $request): View
    {
        $now = CarbonImmutable::now();
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 50) : '';
        // Bukan string (mis. ?payment[]=x) jatuh ke "semua", bukan galat 500.
        $paymentQuery = $request->query('payment');
        $outstanding = $paymentQuery === 'outstanding';
        $payment = is_string($paymentQuery) ? PaymentStatus::tryFrom($paymentQuery) : null;

        $bookings = array_values(array_filter(BookingFixture::all($now), function (array $b) use ($q, $payment, $outstanding) {
            $matchesQ = $q === '' || str_contains(mb_strtolower($b['code'].' '.$b['participant']), mb_strtolower($q));
            $matchesPayment = match (true) {
                $outstanding => BookingFixture::isOutstanding($b),
                $payment !== null => $b['payment'] === $payment,
                default => true,
            };

            return $matchesQ && $matchesPayment;
        }));

        return view('dev.screens.bookings', [
            'theme' => $this->theme($request),
            'bookings' => $bookings,
            'q' => $q,
            'payment' => $payment,
            'outstanding' => $outstanding,
        ]);
    }

    public function bookingShow(Request $request, string $code): View
    {
        return view('dev.screens.booking-show', [
            'theme' => $this->theme($request),
            'booking' => BookingFixture::find($code, CarbonImmutable::now()) ?? abort(404),
        ]);
    }

    public function invoice(Request $request, string $code): View
    {
        return view('dev.screens.invoice', [
            'theme' => $this->theme($request),
            'booking' => BookingFixture::find($code, CarbonImmutable::now()) ?? abort(404),
        ]);
    }

    public function approvals(Request $request): View
    {
        $items = ApprovalFixture::pending(CarbonImmutable::now());
        $ids = array_column($items, 'id');
        $id = (int) $request->query('id');

        return view('dev.screens.approvals', [
            'theme' => $this->theme($request),
            'items' => $items,
            'selectedId' => in_array($id, $ids, true) ? $id : null,
            'taken' => $request->query('demo') === 'taken',
        ]);
    }

    public function today(Request $request): View
    {
        $now = CarbonImmutable::now();
        $nowMinute = $now->hour * 60 + $now->minute;
        $sessions = ScheduleFixture::sessionsFor($now->startOfDay(), $now);
        $active = array_values(array_filter($sessions, fn ($s) => $s['status']->isActive()));
        $open = $nowMinute >= ScheduleFixture::OPEN_MINUTE && $nowMinute < ScheduleFixture::CLOSE_MINUTE;

        $live = $this->liveCourts($active, $nowMinute, $open, fn (array $s) => $s['participant']);

        $hours = [];
        for ($h = intdiv(ScheduleFixture::OPEN_MINUTE, 60); $h < intdiv(ScheduleFixture::CLOSE_MINUTE, 60); $h++) {
            $hours[$h] = count(array_filter($active, fn ($s) => $s['start_minute'] < ($h + 1) * 60 && $s['end_minute'] > $h * 60));
        }

        // Definisi sama dengan filter "Belum lunas" di daftar booking (?payment=outstanding).
        $unpaid = array_values(array_filter(BookingFixture::all($now), [BookingFixture::class, 'isOutstanding']));
        usort($unpaid, fn ($a, $b) => [$a['date'], $a['start']] <=> [$b['date'], $b['start']]);

        $tomorrow = array_values(array_filter(
            ScheduleFixture::sessionsFor($now->startOfDay()->addDay(), $now),
            fn ($s) => $s['status']->isActive(),
        ));

        return view('dev.screens.today', [
            'theme' => $this->theme($request),
            'now' => $now,
            'nowHour' => $open ? $now->hour : null,
            'stats' => [
                'sessions' => count($active),
                'done' => count(array_filter($active, fn ($s) => $s['status'] === SessionStatus::Completed)),
                'cancelled' => count($sessions) - count($active),
                'free' => count(array_filter($live, fn ($l) => $l['status'] === CourtLiveStatus::Available)),
                'courts' => count($live),
                'remaining' => count(array_filter($active, fn ($s) => $s['start_minute'] > $nowMinute)),
                'approvals' => count(ApprovalFixture::pending($now)),
                'unpaid' => count($unpaid),
                'reminders' => count($tomorrow),
            ],
            'live' => $live,
            'hours' => $hours,
            'next' => collect($active)->filter(fn ($s) => $s['start_minute'] > $nowMinute)->sortBy('start_minute')->take(5)->values()->all(),
            'unpaid' => array_slice($unpaid, 0, 5),
            'reminders' => array_slice($tomorrow, 0, 5),
            'courtNames' => array_column(ScheduleFixture::courts(), 'name', 'id'),
        ]);
    }

    /**
     * Layar TV lobi (M10, FR-60). Tanpa interaksi; nama pemain memakai format A-014, tanpa nomor WA dan
     * status bayar (SR-06a). Di aplikasi nyata dibuka lewat tautan bertoken; ?at=HH.MM hanya untuk prototipe.
     */
    public function tv(Request $request): View
    {
        $now = CarbonImmutable::now();
        $at = $request->query('at');
        $frozen = is_string($at) && preg_match('/^([01]\d|2[0-3])\.([0-5]\d)$/', $at, $m);
        if ($frozen) {
            $now = $now->setTime((int) $m[1], (int) $m[2]);
        }
        $nowMinute = $now->hour * 60 + $now->minute;
        $open = $nowMinute >= ScheduleFixture::OPEN_MINUTE && $nowMinute < ScheduleFixture::CLOSE_MINUTE;
        $active = array_values(array_filter(
            ScheduleFixture::sessionsFor($now->startOfDay(), $now),
            fn ($s) => $s['status']->isActive(),
        ));
        $tvName = fn (array $s) => TvName::format($s['participant']).($s['extra'] ? ' +'.$s['extra'] : '');
        $courts = array_column(ScheduleFixture::courts(), null, 'id');

        $upcoming = collect($active)
            ->filter(fn ($s) => $s['start_minute'] > $nowMinute)
            ->sortBy([['start_minute', 'asc'], ['court_id', 'asc']])
            ->take(10)
            ->map(fn ($s) => ['time' => $s['start'], 'court' => $courts[$s['court_id']], 'name' => $tvName($s)])
            ->values()
            ->all();

        return view('tv', [
            'note' => __('tv.prototype_note'),
            'now' => $now,
            'frozen' => $frozen,
            'live' => $this->liveCourts($active, $nowMinute, $open, $tvName),
            'pages' => array_chunk($upcoming, 5),
        ]);
    }

    /** Portal pelanggan: booking saya (FR-83). Pelanggan contoh fiktif; login menunggu OQ-29 (FR-77). */
    public function portal(Request $request): View
    {
        return view('dev.screens.portal.bookings', [
            'theme' => $this->theme($request),
            'bookings' => PortalFixture::myBookings(CarbonImmutable::now()),
        ]);
    }

    /** Portal pelanggan: pilih jadwal (FR-78). Hanya jam kosong, tanpa nama pemain lain (SR-38). */
    public function portalSlots(Request $request): View
    {
        $now = CarbonImmutable::now();
        $courts = ScheduleFixture::physicalCourts();
        $date = $this->portalDate($request->query('date'), $now);

        return view('dev.screens.portal.slots', [
            'theme' => $this->theme($request),
            'date' => $date,
            'days' => array_map(fn ($i) => $now->startOfDay()->addDays($i), range(0, 6)),
            'courts' => $courts,
            'courtId' => $this->courtId($request->query('court'), $courts),
            'free' => PortalFixture::freeStarts($date, $now),
        ]);
    }

    /** Portal pelanggan: ajukan booking + unggah bukti bayar (FR-79, FR-80). Tidak mengirim apa pun. */
    public function portalBook(Request $request): View
    {
        $now = CarbonImmutable::now();
        $courts = ScheduleFixture::physicalCourts();
        $date = $this->portalDate($request->query('date'), $now);
        $courtId = $this->courtId($request->query('court'), $courts);
        $start = $request->query('start');
        $free = PortalFixture::freeStarts($date, $now)[$courtId] ?? [];
        $start = is_string($start) && in_array($start, $free, true) ? $start : null;

        $ends = [];
        if ($start) {
            $startMinute = (int) substr($start, 0, 2) * 60 + (int) substr($start, 3, 2);
            $until = min(PortalFixture::freeUntil($date, $now, $courtId, $startMinute), $startMinute + 180);
            for ($m = $startMinute + 60; $m <= $until; $m += ScheduleFixture::SLOT_MINUTES) {
                $ends[$m] = sprintf('%02d.%02d', intdiv($m, 60), $m % 60);
            }
        }

        return view('dev.screens.portal.book', [
            'theme' => $this->theme($request),
            'date' => $date,
            'court' => collect($courts)->firstWhere('id', $courtId),
            'start' => $start,
            'ends' => $ends,
            'requested' => is_string($request->query('start')),
        ]);
    }

    /** Live court hanya untuk court fisik (BR-01). */
    private function liveCourts(array $active, int $nowMinute, bool $open, callable $name): array
    {
        $live = [];
        foreach (ScheduleFixture::physicalCourts() as $court) {
            $mine = array_values(array_filter($active, fn ($s) => $s['court_id'] === $court['id']));
            $current = collect($mine)->first(fn ($s) => $s['start_minute'] <= $nowMinute && $s['end_minute'] > $nowMinute);
            $next = collect($mine)->sortBy('start_minute')->first(fn ($s) => $s['start_minute'] > $nowMinute);
            $live[] = [
                'court' => $court,
                'status' => ! $open ? CourtLiveStatus::Closed : ($current ? CourtLiveStatus::Booked : CourtLiveStatus::Available),
                'now' => $current ? ['time' => $current['start'].'–'.$current['end'], 'name' => $name($current)] : null,
                'next' => $next ? ['time' => $next['start'], 'name' => $name($next)] : null,
            ];
        }

        return $live;
    }

    private function date(mixed $value, CarbonImmutable $fallback): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            if ($parsed && $parsed->format('Y-m-d') === $value) {
                return $parsed;
            }
        }

        return $fallback->startOfDay();
    }

    /** Tanggal portal: hanya hari ini s.d. 6 hari ke depan (rentang navigator prototipe). */
    private function portalDate(mixed $value, CarbonImmutable $now): CarbonImmutable
    {
        $date = $this->date($value, $now);
        $today = $now->startOfDay();

        return $date->betweenIncluded($today, $today->addDays(6)) ? $date : $today;
    }

    private function courtId(mixed $value, array $courts, ?int $default = 1): ?int
    {
        $ids = array_column($courts, 'id');

        return in_array((int) $value, $ids, true) ? (int) $value : $default;
    }

    private function theme(Request $request): ?string
    {
        $theme = $request->query('theme');

        return in_array($theme, ['light', 'dark'], true) ? $theme : null;
    }
}
