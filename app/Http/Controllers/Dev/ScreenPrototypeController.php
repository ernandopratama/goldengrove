<?php

namespace App\Http\Controllers\Dev;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Domain\Booking\Enums\ApprovalStatus;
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

        $all = BookingFixture::all($now);
        $summary = [
            'total' => count($all),
            'pending' => count(ApprovalFixture::pending($now)),
            'outstanding' => count(array_filter($all, fn (array $b) => BookingFixture::isOutstanding($b))),
            'cancelled' => count(array_filter($all, fn (array $b) => $b['status'] === SessionStatus::Cancelled)),
        ];

        $bookings = array_values(array_filter($all, function (array $b) use ($q, $payment, $outstanding) {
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
            'summary' => $summary,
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
        $now = CarbonImmutable::now();
        $queryTab = $request->query('tab');
        $tab = in_array($queryTab, ['approved', 'rejected'], true) ? $queryTab : 'pending';
        $items = ApprovalFixture::forTab($tab, $now);
        $counts = [
            'pending' => count(ApprovalFixture::pending($now)),
            'approved' => count(ApprovalFixture::forTab('approved', $now)),
            'rejected' => count(ApprovalFixture::forTab('rejected', $now)),
        ];
        $ids = array_column($items, 'id');
        $id = (int) $request->query('id');

        return view('dev.screens.approvals', [
            'theme' => $this->theme($request),
            'tab' => $tab,
            'counts' => $counts,
            'items' => $items,
            'selectedId' => in_array($id, $ids, true) ? $id : null,
            'taken' => $tab === 'pending' && $request->query('demo') === 'taken',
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
        $hourSessions = [];
        for ($h = intdiv(ScheduleFixture::OPEN_MINUTE, 60); $h < intdiv(ScheduleFixture::CLOSE_MINUTE, 60); $h++) {
            $inHour = array_values(array_filter($active, fn ($s) => $s['start_minute'] < ($h + 1) * 60 && $s['end_minute'] > $h * 60));
            usort($inHour, fn ($a, $b) => [$a['start_minute'], $a['court_id']] <=> [$b['start_minute'], $b['court_id']]);
            $hourSessions[$h] = $inHour;
            $hours[$h] = count($inHour);
        }
        $courtNames = array_column(ScheduleFixture::courts(), 'name', 'id');

        // Definisi sama dengan filter "Belum lunas" di daftar booking (?payment=outstanding).
        $unpaid = array_values(array_filter(BookingFixture::all($now), [BookingFixture::class, 'isOutstanding']));
        usort($unpaid, fn ($a, $b) => [$a['date'], $a['start']] <=> [$b['date'], $b['start']]);

        $tomorrow = array_values(array_filter(
            ScheduleFixture::sessionsFor($now->startOfDay()->addDay(), $now),
            fn ($s) => $s['status']->isActive(),
        ));

        // Sesi aktif per hari minggu ini (Senin–Minggu) dan total minggu lalu, untuk grafik "hari tersibuk".
        $activeOn = fn (CarbonImmutable $day) => array_values(array_filter(ScheduleFixture::sessionsFor($day, $now), fn ($s) => $s['status']->isActive()));
        $monday = $now->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $week = [];
        $lastWeekTotal = 0;
        for ($d = 0; $d < 7; $d++) {
            $week[] = ['date' => $monday->addDays($d), 'count' => count($activeOn($monday->addDays($d)))];
            $lastWeekTotal += count($activeOn($monday->subWeek()->addDays($d)));
        }
        $weekTotal = array_sum(array_column($week, 'count'));

        $peaks = $this->peakRanges($hours);

        // Court-jam: durasi sesi aktif di court fisik saja (Off-Court bukan lapangan, BR-01).
        $physical = ScheduleFixture::physicalCourts();
        $physicalIds = array_column($physical, 'id');
        // $courtId null = semua court fisik; selain itu hanya court tersebut.
        $hoursOf = fn (array $list, ?int $courtId = null) => array_sum(array_map(
            fn ($s) => ($courtId === null ? in_array($s['court_id'], $physicalIds, true) : $s['court_id'] === $courtId)
                ? ($s['end_minute'] - $s['start_minute']) / 60 : 0,
            $list,
        ));
        // Tren 7 hari dengan hari ini di tengah (3 hari lalu s.d. 3 hari lagi; hari depan = jadwal yang sudah ada),
        // satu seri untuk "semua court" dan satu per court fisik.
        $trendDays = [];
        for ($o = -3; $o <= 3; $o++) {
            $day = $now->startOfDay()->addDays($o);
            $trendDays[] = ['date' => $day, 'sessions' => $o === 0 ? $active : $activeOn($day), 'today' => $o === 0];
        }
        $lastWeekSameDay = $activeOn($now->startOfDay()->subWeek());
        $hoursSeries = [];
        foreach ([null, ...$physicalIds] as $courtId) {
            $trend = array_map(fn ($d) => ['date' => $d['date'], 'today' => $d['today'], 'hours' => $hoursOf($d['sessions'], $courtId)], $trendDays);
            $todayHours = $hoursOf($active, $courtId);
            $hoursSeries[] = [
                'id' => $courtId ?? 0,
                'name' => $courtId === null ? null : collect($physical)->firstWhere('id', $courtId)['name'],
                'hours' => $todayHours,
                'delta' => $todayHours - $hoursOf($lastWeekSameDay, $courtId),
                'trend' => $trend,
            ];
        }

        // Kalender bulanan per court: jam terpakai tiap hari. Bulan dari ?month=YYYY-MM (dibatasi 12 bulan dari bulan ini),
        // court yang terbuka pertama dari ?court=.
        $thisMonth = $now->startOfMonth();
        $month = $thisMonth;
        $monthParam = $request->query('month');
        if (is_string($monthParam) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)) {
            $candidate = CarbonImmutable::createFromFormat('!Y-m', $monthParam);
            if ($candidate && abs($thisMonth->diffInMonths($candidate, false)) <= 12) {
                $month = $candidate;
            }
        }
        $calendarDays = [];
        for ($d = 0; $d < $month->daysInMonth; $d++) {
            $day = $month->addDays($d);
            $list = $day->isSameDay($now) ? $active : $activeOn($day);
            $hoursByCourt = array_combine($physicalIds, array_map(fn ($id) => $day->isSameDay($now) || ! ScheduleFixture::isQuietDay($day, $id) ? $hoursOf($list, $id) : 0.0, $physicalIds));
            $calendarDays[] = [
                'date' => $day,
                'hours' => $hoursByCourt,
                'status' => array_combine($physicalIds, array_map(fn ($id) => ScheduleFixture::dayStatus($day, $id, $hoursByCourt[$id]), $physicalIds)),
            ];
        }
        $calendar = [
            'month' => $month,
            'prev' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'canPrev' => $month->gt($thisMonth->subMonths(12)),
            'canNext' => $month->lt($thisMonth->addMonths(12)),
            'lead' => $month->dayOfWeekIso - 1,
            'days' => $calendarDays,
        ];
        $courtParam = $request->query('court');
        $startCourtId = is_scalar($courtParam) && in_array((int) $courtParam, $physicalIds, true) ? (int) $courtParam : $physicalIds[0];

        $statusCounts = [];
        foreach ([SessionStatus::Completed, SessionStatus::Scheduled, SessionStatus::Rescheduled, SessionStatus::Cancelled] as $status) {
            $statusCounts[] = ['status' => $status, 'count' => count(array_filter($sessions, fn ($s) => $s['status'] === $status))];
        }

        return view('dev.screens.today', [
            'theme' => $this->theme($request),
            'now' => $now,
            'nowHour' => $open ? $now->hour : null,
            'stats' => [
                'sessions' => count($active),
                'free' => count(array_filter($live, fn ($l) => $l['status'] === CourtLiveStatus::Available)),
                'courts' => count($live),
                'approvals' => count(ApprovalFixture::pending($now)),
                'unpaid' => count($unpaid),
                'reminders' => count($tomorrow),
            ],
            'live' => $live,
            'hours' => $hours,
            'hourSessions' => $hourSessions,
            'courtNames' => $courtNames,
            'peaks' => $peaks,
            'week' => $week,
            'weekDelta' => $lastWeekTotal > 0 ? (int) round(($weekTotal - $lastWeekTotal) / $lastWeekTotal * 100) : null,
            'hoursSeries' => $hoursSeries,
            'calendar' => $calendar,
            'startCourtId' => $startCourtId,
            'statusCounts' => $statusCounts,
            'sessionTotal' => count($sessions),
            'next' => collect($active)->filter(fn ($s) => $s['start_minute'] > $nowMinute)->sortBy('start_minute')->take(5)->values()->all(),
            'unpaid' => array_slice($unpaid, 0, 5),
            'reminders' => array_slice($tomorrow, 0, 5),
            'courtNames' => array_column(ScheduleFixture::courts(), 'name', 'id'),
        ]);
    }

    /**
     * Detail satu hari satu court untuk modal kalender "Jadwal court" (potongan HTML yang diambil lewat fetch).
     * Perawatan dan Libur adalah contoh fiktif (OQ-39), jadi sesi tidak ditampilkan untuk keduanya. Tanggal dibatasi
     * 13 bulan dari bulan ini dan court harus court fisik; selain itu 404.
     */
    public function courtDay(Request $request): View
    {
        $now = CarbonImmutable::now();
        $raw = $request->query('date');
        $date = $this->date($raw, $now);
        abort_unless(
            is_string($raw) && $date->format('Y-m-d') === $raw
                && abs($now->startOfMonth()->diffInMonths($date->startOfMonth(), false)) <= 13,
            404,
        );
        $courtParam = $request->query('court');
        $court = collect(ScheduleFixture::physicalCourts())->firstWhere('id', is_scalar($courtParam) ? (int) $courtParam : 0);
        abort_if($court === null, 404);

        $sessions = ScheduleFixture::courtDaySessions($date, $court['id'], $now);
        $active = array_values(array_filter($sessions, fn ($s) => $s['status']->isActive()));
        $hours = array_sum(array_map(fn ($s) => ($s['end_minute'] - $s['start_minute']) / 60, $active));

        $live = null;
        if ($date->isSameDay($now)) {
            $nowMinute = $now->hour * 60 + $now->minute;
            $open = $nowMinute >= ScheduleFixture::OPEN_MINUTE && $nowMinute < ScheduleFixture::CLOSE_MINUTE;
            $todayActive = array_values(array_filter(ScheduleFixture::sessionsFor($date, $now), fn ($s) => $s['status']->isActive()));
            $live = collect($this->liveCourts($todayActive, $nowMinute, $open, fn (array $s) => $s['participant']))
                ->first(fn ($l) => $l['court']['id'] === $court['id']);
        }

        // Slot kosong: celah antarsesi aktif selama jam operasional, kelipatan 30 menit (langkah slot BR-02/booking).
        // Hari yang sudah lewat dan bagian hari ini yang sudah lewat tidak ditawarkan.
        $gaps = [];
        if (! $date->endOfDay()->isBefore($now)) {
            $cursor = ScheduleFixture::OPEN_MINUTE;
            if ($date->isSameDay($now)) {
                $cursor = max($cursor, (int) (ceil(($now->hour * 60 + $now->minute) / 30) * 30));
            }
            foreach ([...$active, ['start_minute' => ScheduleFixture::CLOSE_MINUTE, 'end_minute' => ScheduleFixture::CLOSE_MINUTE]] as $s) {
                if ($s['start_minute'] - $cursor >= 30) {
                    $gaps[] = ['start_minute' => $cursor, 'end_minute' => $s['start_minute']];
                }
                $cursor = max($cursor, $s['end_minute']);
            }
        }

        return view('dev.screens.court-day', [
            'date' => $date,
            'court' => $court,
            'courts' => ScheduleFixture::physicalCourts(),
            'gaps' => $gaps,
            'sessions' => $sessions,
            'active' => $active,
            'hours' => $hours,
            'capacity' => (ScheduleFixture::CLOSE_MINUTE - ScheduleFixture::OPEN_MINUTE) / 60,
            'status' => ScheduleFixture::dayStatus($date, $court['id'], $hours),
            'live' => $live,
        ]);
    }

    /**
     * Potongan HTML isi modal "Detail jam" (kartu "Sesi berjalan per jam"). Memakai modal yang sama dengan Detail hari.
     * Hanya hari ini; ?hour = jam mulai 6–21.
     */
    public function todayHour(Request $request): View
    {
        $now = CarbonImmutable::now();
        $raw = $request->query('hour');
        $first = intdiv(ScheduleFixture::OPEN_MINUTE, 60);
        $last = intdiv(ScheduleFixture::CLOSE_MINUTE, 60) - 1;
        abort_unless(is_string($raw) && preg_match('/^\d{1,2}$/', $raw) && (int) $raw >= $first && (int) $raw <= $last, 404);
        $hour = (int) $raw;

        $active = array_values(array_filter(
            ScheduleFixture::sessionsFor($now->startOfDay(), $now),
            fn ($s) => $s['status']->isActive(),
        ));
        $counts = [];
        for ($h = $first; $h <= $last; $h++) {
            $counts[$h] = count(array_filter($active, fn ($s) => $s['start_minute'] < ($h + 1) * 60 && $s['end_minute'] > $h * 60));
        }
        $sessions = array_values(array_filter($active, fn ($s) => $s['start_minute'] < ($hour + 1) * 60 && $s['end_minute'] > $hour * 60));
        usort($sessions, fn ($a, $b) => [$a['start_minute'], $a['court_id']] <=> [$b['start_minute'], $b['court_id']]);

        $physicalIds = array_column(ScheduleFixture::physicalCourts(), 'id');
        $courtMinutes = 0;
        foreach ($sessions as $s) {
            if (in_array($s['court_id'], $physicalIds, true)) {
                $courtMinutes += min($s['end_minute'], ($hour + 1) * 60) - max($s['start_minute'], $hour * 60);
            }
        }
        $nowMinute = $now->hour * 60 + $now->minute;

        return view('dev.screens.today-hour', [
            'date' => $now,
            'hour' => $hour,
            'sessions' => $sessions,
            'courtNames' => array_column(ScheduleFixture::courts(), 'name', 'id'),
            'courtsUsed' => count(array_unique(array_column(array_filter($sessions, fn ($s) => in_array($s['court_id'], $physicalIds, true)), 'court_id'))),
            'courtsTotal' => count($physicalIds),
            'people' => array_sum(array_map(fn ($s) => 1 + $s['extra'], $sessions)),
            'occupancy' => $physicalIds ? (int) round($courtMinutes / (count($physicalIds) * 60) * 100) : 0,
            'isNow' => $nowMinute >= $hour * 60 && $nowMinute < ($hour + 1) * 60,
            'isPeak' => collect($this->peakRanges($counts))->contains(fn ($p) => $hour >= $p['from'] && $hour < $p['to']),
        ]);
    }

    /** Jam ramai = semua jam dengan jumlah sesi tertinggi, digabung menjadi rentang berurutan. */
    private function peakRanges(array $hours): array
    {
        $peakCount = max($hours);
        $peaks = [];
        foreach ($hours as $h => $count) {
            if ($peakCount === 0 || $count !== $peakCount) {
                continue;
            }
            if ($peaks && end($peaks)['to'] === $h) {
                $peaks[array_key_last($peaks)]['to'] = $h + 1;
            } else {
                $peaks[] = ['from' => $h, 'to' => $h + 1];
            }
        }

        return $peaks;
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

        return view('dev.screens.tv', [
            'now' => $now,
            'frozen' => $frozen,
            'live' => $this->liveCourts($active, $nowMinute, $open, $tvName),
            'pages' => array_chunk($upcoming, 5),
        ]);
    }

    /** Tiket pelanggan (FR-84): hanya booking yang sudah disetujui; tanpa tautan ke layar staf. */
    public function portalTicket(Request $request, string $code): View
    {
        return view('dev.screens.portal.ticket', [
            'theme' => $this->theme($request),
            'booking' => PortalFixture::ticket($code, CarbonImmutable::now()) ?? abort(404),
        ]);
    }

    /** Invoice pelanggan (FR-84): tiket yang sama dengan riwayat pembayaran; hanya booking yang sudah disetujui. */
    public function portalInvoice(Request $request, string $code): View
    {
        return view('dev.screens.portal.invoice', [
            'theme' => $this->theme($request),
            'booking' => PortalFixture::invoice($code, CarbonImmutable::now()) ?? abort(404),
        ]);
    }

    /** Masuk pelanggan (SR-28): keadaan contoh lewat ?demo=error|throttle; tidak ada akun yang diperiksa. */
    public function portalLogin(Request $request): View
    {
        $demo = $request->query('demo');

        return view('dev.screens.portal.login', [
            'theme' => $this->theme($request),
            'demo' => in_array($demo, ['error', 'throttle'], true) ? $demo : null,
        ]);
    }

    /** Daftar pelanggan (FR-77): keadaan contoh lewat ?demo=invalid; tidak ada akun yang dibuat. */
    public function portalRegister(Request $request): View
    {
        return view('dev.screens.portal.register', [
            'theme' => $this->theme($request),
            'demo' => $request->query('demo') === 'invalid' ? 'invalid' : null,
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
        $courtId = $this->courtId($request->query('court'), $courts);
        $days = array_map(fn ($i) => $now->startOfDay()->addDays($i), range(0, 6));
        $free = PortalFixture::freeStarts($date, $now);

        // Jumlah jam mulai kosong per tanggal (court terpilih) dan per court (tanggal terpilih), hanya angka tanpa nama pemain (SR-38).
        $perDay = [];
        $nearest = null;
        foreach ($days as $day) {
            $dayFree = PortalFixture::freeStarts($day, $now);
            $perDay[$day->toDateString()] = count($dayFree[$courtId] ?? []);
            // Jam kosong terdekat sejak tanggal terpilih: court terpilih lebih dulu, lalu court lain.
            if ($nearest === null && $day->greaterThanOrEqualTo($date)) {
                foreach ([$courtId, ...array_diff(array_column($courts, 'id'), [$courtId])] as $cid) {
                    $times = $dayFree[$cid] ?? [];
                    if ($times !== [] && ! ($day->isSameDay($date) && $cid === $courtId)) {
                        $nearest = ['date' => $day, 'court' => collect($courts)->firstWhere('id', $cid), 'time' => $times[0]];
                        break;
                    }
                }
            }
        }

        return view('dev.screens.portal.slots', [
            'theme' => $this->theme($request),
            'date' => $date,
            'days' => $days,
            'courts' => $courts,
            'courtId' => $courtId,
            'free' => $free,
            'perDay' => $perDay,
            'nearest' => $nearest,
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

    /**
     * Ubah jadwal oleh pelanggan (D-050, D-052): hanya booking yang disetujui; setelah batas 23.59 hari H-1 formulir dikunci.
     * Durasi tetap sama dengan booking awal (usulan, OQ-51). Pilihan lewat query, tanpa menyimpan apa pun.
     */
    public function portalReschedule(Request $request, string $code): View
    {
        $now = CarbonImmutable::now();
        $booking = collect(PortalFixture::myBookings($now))->first(fn (array $b) => $b['code'] === $code && $b['status'] === ApprovalStatus::Approved)
            ?? abort(404);

        $courts = ScheduleFixture::physicalCourts();
        $date = $this->portalDate($request->query('date'), $now);
        $currentCourt = collect($courts)->firstWhere('name', $booking['court']);
        $courtId = $this->courtId($request->query('court'), $courts, $currentCourt['id'] ?? $courts[0]['id']);
        $minutes = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
        $duration = $minutes($booking['end']) - $minutes($booking['start']);

        // Jam mulai yang muat sepanjang durasi booking dan bukan slot saat ini.
        $free = array_values(array_filter(
            PortalFixture::freeStarts($date, $now)[$courtId] ?? [],
            fn (string $t) => PortalFixture::freeUntil($date, $now, $courtId, $minutes($t)) >= $minutes($t) + $duration
                && ! ($date->isSameDay($booking['date']) && $courtId === ($currentCourt['id'] ?? 0) && $t === $booking['start']),
        ));
        $start = $request->query('start');
        $start = is_string($start) && in_array($start, $free, true) ? $start : null;

        return view('dev.screens.portal.reschedule', [
            'theme' => $this->theme($request),
            'booking' => $booking,
            'date' => $date,
            'days' => array_map(fn ($i) => $now->startOfDay()->addDays($i), range(0, 6)),
            'courts' => $courts,
            'courtId' => $courtId,
            'free' => $free,
            'start' => $start,
            'duration' => $duration,
            'endOf' => fn (string $t) => sprintf('%02d.%02d', intdiv($minutes($t) + $duration, 60), ($minutes($t) + $duration) % 60),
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
                'now' => $current ? [
                    'time' => $current['start'].'–'.$current['end'],
                    'name' => $name($current),
                    // Persen sesi yang sudah berjalan, untuk bar progres layar TV (tanpa hitung mundur, OQ-41).
                    'progress' => (int) round(($nowMinute - $current['start_minute']) / max(1, $current['end_minute'] - $current['start_minute']) * 100),
                ] : null,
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
