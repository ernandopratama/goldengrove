@php
    use App\Domain\Billing\Enums\PaymentStatus;
    use App\Domain\Display\Enums\CourtLiveStatus;
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();

    /*
     * Susunan dasbor mengikuti referensi yang dipilih pemilik (D-054): kartu utama, tren mingguan, court-jam,
     * daftar tindakan, jadwal per court, sebaran per jam, komposisi status. Warna, huruf, ikon, dan ilustrasi
     * tetap milik Golden Grove (D-005, D-036). Grafik mengikuti skill dataviz: satu seri per grafik, satu warna
     * sorotan, legenda berteks, tooltip, tabel alternatif. HTML/CSS agar teks berukuran nyata di HP.
     */
    $num = fn (float $x) => number_format($x, fmod($x, 1) === 0.0 ? 0 : 1, $locale === 'id' ? ',' : '.', '');
    $signed = fn (float $x) => ($x > 0 ? '+' : ($x < 0 ? '−' : '±')).$num(abs($x));
    $hourLabel = fn (int $h) => sprintf('%02d.00', $h);
    $dayName = fn ($d, string $f = 'l') => $d->locale($locale)->translatedFormat($f);

    $used = count(array_filter($live, fn ($l) => $l['status'] === CourtLiveStatus::Booked));
    $closed = collect($live)->every(fn ($l) => $l['status'] === CourtLiveStatus::Closed);
    $weekMax = max(1, max(array_column($week, 'count')));
    $weekAvg = array_sum(array_column($week, 'count')) / 7;
    $busiest = collect($week)->sortByDesc('count')->first();
    $dotMax = max(4, max($hours));
    $statusTotal = max(1, array_sum(array_column($statusCounts, 'count')));

    $toneBg = ['success' => 'bg-success', 'info' => 'bg-info', 'neutral' => 'bg-neutral', 'danger' => 'bg-danger', 'warning' => 'bg-gold'];
    $toneStroke = ['success' => 'stroke-success', 'info' => 'stroke-info', 'neutral' => 'stroke-neutral', 'danger' => 'stroke-danger'];
    $card = 'flex min-w-0 flex-col gap-4 rounded-xl border border-border bg-surface p-5';
    $title = 'font-display text-xl font-medium text-strong';
    $roundLink = 'gg-press flex size-11 shrink-0 items-center justify-center rounded-full border-2 border-primary text-primary hover:bg-surface-2';
@endphp

<x-layouts.app :title="__('today.title')" active="today" :theme="$theme">
    <x-slot:actions>
        <div class="hidden flex-wrap items-center gap-2 lg:flex">
            <span class="inline-flex min-h-11 items-center gap-2 rounded-full border border-border bg-surface px-4 text-sm text-text">
                <x-ui.icon name="land-plot" class="size-4 text-primary" />Golden Grove
            </span>
            <span class="inline-flex min-h-11 items-center gap-2 rounded-full border border-border bg-surface px-4 text-sm text-text">
                <x-ui.icon name="calendar" class="size-4 text-primary" />{{ __('today.updated', ['time' => $now->locale($locale)->translatedFormat('D, j F Y, H.i')]) }}
            </span>
        </div>
    </x-slot:actions>

    <div class="flex flex-col gap-4 px-4 py-3 lg:pt-2">
        <p class="text-muted lg:hidden">{{ $now->locale($locale)->translatedFormat('l, j F Y, H.i') }}</p>

        {{-- Urutan DOM = prioritas di HP. md: 2 kolom. xl: 4 kolom, dua baris seperti referensi. --}}
        <div class="grid gap-4 md:grid-cols-2 md:[grid-template-areas:'hero_todo'_'sched_hour'_'status_week'_'util_util']
            xl:grid-cols-[repeat(3,minmax(0,1fr))_minmax(0,0.95fr)] xl:[grid-template-areas:'hero_week_util_todo'_'sched_hour_hour_status']">

            {{-- Kartu utama: court terpakai sekarang (FR-23). --}}
            <section aria-labelledby="t-live" class="relative isolate flex min-h-56 min-w-0 flex-col justify-between gap-4 overflow-hidden rounded-xl bg-brand-deep p-5 text-on-brand-deep md:[grid-area:hero]">
                {{-- Foto dekoratif lapangan Golden Grove (public/images/hero-court.jpg), dipotong ke bagian lapangan. Lapisan gelap menjaga teks putih tetap terbaca. --}}
                <img src="{{ asset('images/hero-court.jpg') }}" alt="" width="360" height="640" decoding="async"
                    class="pointer-events-none absolute inset-0 -z-20 size-full object-cover object-[50%_60%] md:object-bottom">
                <span class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-b from-brand-deep/85 via-brand-deep/25 to-brand-deep/80" aria-hidden="true"></span>

                <h2 id="t-live" class="font-display text-2xl font-medium text-on-brand-deep">{{ __('today.live') }}</h2>

                <div class="flex items-center gap-3 rounded-lg bg-on-brand-deep/10 p-3 ring-1 ring-on-brand-deep/15 backdrop-blur-sm">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full ring-1 ring-on-brand-deep/40"><x-ui.icon name="land-plot" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm opacity-85">{{ __('today.live_active') }}</p>
                        @if ($closed)
                            <p class="font-display text-2xl font-bold">{{ __('today.live_closed') }}</p>
                        @else
                            <p class="flex flex-wrap items-baseline gap-x-2">
                                <span class="tabular font-display text-4xl leading-none font-bold">{{ $used }}<span class="text-xl opacity-80">/{{ count($live) }}</span></span>
                                <span class="text-sm opacity-85">{{ __('today.live_used') }}</span>
                            </p>
                        @endif
                    </div>
                    <a href="{{ route('dev.screens.schedule', $keep) }}" aria-label="{{ __('today.open_schedule') }}"
                        class="gg-press flex size-11 shrink-0 items-center justify-center rounded-full bg-on-brand-deep text-brand-deep">
                        <x-ui.icon name="chevron-right" class="size-5" />
                    </a>
                </div>
            </section>

            {{-- Perlu tindakan: approval, tagihan belum lunas, reminder besok --}}
            <section aria-labelledby="t-act" class="flex min-w-0 flex-col gap-1 rounded-xl border border-border bg-linear-to-b from-surface from-40% to-surface-2 p-5 md:[grid-area:todo]">
                <h2 id="t-act" class="{{ $title }}">{{ __('today.actions') }}</h2>
                <ul class="flex flex-col divide-y divide-border">
                    <li>
                        <a href="{{ route('dev.screens.approvals', $keep) }}" class="gg-press grid grid-cols-[0.625rem_minmax(0,1fr)_1.25rem] items-center gap-x-3 py-2">
                            <span class="size-2.5 rounded-full bg-gold" aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-semibold text-strong">{{ __('today.kpi.approvals') }}</span>
                                    <x-ui.badge tone="warning">{{ __('nav.approvals_count', ['count' => $stats['approvals']]) }}</x-ui.badge>
                                </span>
                                <span class="block text-sm text-muted">{{ __('today.approvals_sub') }}</span>
                            </span>
                            <x-ui.icon name="chevron-right" class="size-5 text-muted" />
                        </a>
                    </li>
                    @foreach (array_slice($unpaid, 0, 1) as $b)
                        <li>
                            <a href="{{ route('dev.screens.bookings.show', array_merge(['code' => $b['code']], $keep)) }}" class="gg-press grid grid-cols-[0.625rem_minmax(0,1fr)_1.25rem] items-center gap-x-3 py-2">
                                <span class="size-2.5 rounded-full {{ $b['payment'] === PaymentStatus::Unpaid ? 'bg-danger' : 'bg-gold' }}" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="truncate font-semibold text-strong">{{ $b['participant'] }}</span>
                                        <x-ui.status-badge :status="$b['payment']" />
                                    </span>
                                    <span class="tabular block text-sm text-muted">{{ __('today.unpaid_sub', ['date' => $b['date']->locale($locale)->translatedFormat('D, j M').', '.$b['start'], 'amount' => Money::format($b['total'] - $b['paid'])]) }}</span>
                                </span>
                                <x-ui.icon name="chevron-right" class="size-5 text-muted" />
                            </a>
                        </li>
                    @endforeach
                    @if ($first = $reminders[0] ?? null)
                        <li class="grid grid-cols-[0.625rem_minmax(0,1fr)_auto] items-center gap-x-3 py-2">
                            <span class="size-2.5 rounded-full bg-info" aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-semibold text-strong">{{ __('today.reminders_short') }}</span>
                                    <x-ui.badge tone="info">{{ __('today.reminders_pending', ['count' => $stats['reminders']]) }}</x-ui.badge>
                                </span>
                                <span class="tabular block truncate text-sm text-muted">{{ __('today.reminders_first', ['time' => $first['start'], 'name' => $first['participant']]) }}</span>
                            </span>
                            <x-ui.button variant="secondary" icon="message-circle" :aria-label="__('today.send_label', ['name' => $first['participant']])"
                                :data-toast="__('today.sent_prototype')" data-toast-tone="info">{{ __('today.send') }}</x-ui.button>
                        </li>
                    @endif
                </ul>
                <a href="{{ route('dev.screens.bookings', $keep + ['payment' => 'outstanding']) }}" class="mt-auto inline-flex min-h-11 items-center text-sm font-semibold text-link">
                    {{ __('today.see_unpaid', ['count' => $stats['unpaid']]) }}
                </a>
            </section>

            {{-- Jadwal court: tab court (ikon + nomor), kalender bulanan jam terpakai, status live court (FR-23).
                 Bulan lewat ?month=YYYY-MM, court awal lewat ?court=. Tingkat warna hanya ambang tampilan (bukan aturan bisnis).
                 Lingkaran hari berukuran 32 px di dalam area ketuk 36 px × lebar kolom, agar rapi tapi tetap mudah diketuk. --}}
            <section aria-labelledby="t-sched" class="{{ $card }} md:[grid-area:sched] xl:h-[39rem]">
                <header class="flex items-start justify-between gap-3">
                    <h2 id="t-sched" class="{{ $title }}">{{ __('today.court_schedule') }}</h2>
                    <a href="{{ route('dev.screens.schedule', $keep) }}" aria-label="{{ __('today.open_schedule') }}" class="{{ $roundLink }}"><x-ui.icon name="chevron-right" class="size-5" /></a>
                </header>
                @php
                    // Warna status harian: pasangan teks/latar memakai token yang sudah diuji kontras. Perawatan juga diberi ikon agar tidak bergantung pada warna.
                    $calStyle = [
                        'available' => 'border-2 border-primary bg-surface-2 text-text',
                        'partial' => 'bg-(--gg-day-partial) text-(color:--gg-day-on-partial)',
                        'full' => 'bg-info text-surface',
                        // Hari yang sudah lewat dan punya sesi = Selesai (kuning, sama dengan sesi selesai di grafik dan modal).
                        'done' => 'bg-gold text-on-gold ring-1 ring-inset ring-on-gold/30',
                        'maintenance' => 'border-2 border-warning-text bg-warning-bg text-warning-text',
                        'holiday' => 'bg-danger text-surface',
                    ];
                    $monthLabel = $calendar['month']->locale($locale)->translatedFormat('F Y');
                    $navLink = 'gg-press flex size-10 shrink-0 items-center justify-center rounded-full text-strong hover:bg-surface-2';
                @endphp
                <div data-tabs class="flex flex-1 flex-col gap-3">
                    <div role="tablist" aria-labelledby="t-sched" class="grid grid-cols-4 gap-1.5 border-b border-border pb-4">
                        @foreach ($live as $l)
                            @php $cid = $l['court']['id']; $sel = $cid === $startCourtId; @endphp
                            <button type="button" role="tab" id="court-tab-{{ $cid }}" aria-controls="court-panel-{{ $cid }}"
                                aria-selected="{{ $sel ? 'true' : 'false' }}" tabindex="{{ $sel ? '0' : '-1' }}"
                                aria-label="{{ $l['court']['name'] }}, {{ $l['status']->label() }}" title="{{ $l['court']['name'] }}, {{ $l['status']->label() }}"
                                class="gg-press inline-flex min-h-10 cursor-pointer items-center justify-center gap-1 rounded-full px-1.5 text-sm font-semibold aria-selected:bg-(--gg-day-partial) aria-selected:text-(color:--gg-day-on-partial) aria-[selected=false]:bg-surface-2 aria-[selected=false]:text-text">
                                <x-schedule.court-tab-label :name="$l['court']['name']" />
                                {{-- Status live sekarang (FR-23): bentuk ikon membedakan, bukan warna --}}
                                <x-ui.icon :name="$l['status']->icon()" class="size-3.5 shrink-0" />
                            </button>
                        @endforeach
                    </div>

                    {{-- Panel kalender: pindah bulan mengganti isi wadah ini lewat fetch (tanpa muat ulang halaman); tanpa JS tautan memuat halaman. --}}
                    <div data-cal-panels class="contents">
                    @foreach ($live as $l)
                        @php $cid = $l['court']['id']; @endphp
                        <div role="tabpanel" id="court-panel-{{ $cid }}" aria-labelledby="court-tab-{{ $cid }}" data-live-court
                            class="flex flex-col gap-1" @unless ($cid === $startCourtId) hidden @endunless>
                            {{-- Kepala bulan: panah ghost di tepi, nama bulan di tengah. Pindah bulan lewat fetch, tanpa memuat ulang halaman. --}}
                            <div class="-my-1 flex items-center justify-between gap-2">
                                @if ($calendar['canPrev'])
                                    <a href="{{ route('dev.screens.today', $keep + ['month' => $calendar['prev'], 'court' => $cid]) }}" data-cal-nav="prev" aria-label="{{ __('today.cal_prev') }}" class="{{ $navLink }}"><x-ui.icon name="chevron-left" class="size-5" /></a>
                                @else
                                    <span aria-disabled="true" class="{{ $navLink }} opacity-40"><x-ui.icon name="chevron-left" class="size-5" /><span class="sr-only">{{ __('today.cal_prev') }}</span></span>
                                @endif
                                <p class="font-display text-base font-medium text-strong">{{ $monthLabel }}</p>
                                @if ($calendar['canNext'])
                                    <a href="{{ route('dev.screens.today', $keep + ['month' => $calendar['next'], 'court' => $cid]) }}" data-cal-nav="next" aria-label="{{ __('today.cal_next') }}" class="{{ $navLink }}"><x-ui.icon name="chevron-right" class="size-5" /></a>
                                @else
                                    <span aria-disabled="true" class="{{ $navLink }} opacity-40"><x-ui.icon name="chevron-right" class="size-5" /><span class="sr-only">{{ __('today.cal_next') }}</span></span>
                                @endif
                            </div>

                            <div class="grid grid-cols-7 text-center text-xs text-muted" aria-hidden="true">
                                @for ($w = 0; $w < 7; $w++)
                                    <span class="py-1">{{ $calendar['month']->startOfWeek(\Carbon\CarbonImmutable::MONDAY)->addDays($w)->locale($locale)->translatedFormat('D') }}</span>
                                @endfor
                            </div>
                            <ol aria-label="{{ $monthLabel }}" class="tabular grid grid-cols-7">
                                @for ($b = 0; $b < $calendar['lead']; $b++)
                                    <li aria-hidden="true"></li>
                                @endfor
                                @foreach ($calendar['days'] as $d)
                                    @php
                                        $h = $d['hours'][$cid];
                                        $st = $d['status'][$cid];
                                        $isDone = $d['date']->lt($now->startOfDay()) && in_array($st, [\App\Domain\Display\Enums\CourtDayStatus::Partial, \App\Domain\Display\Enums\CourtDayStatus::Full], true);
                                        $isToday = $d['date']->isSameDay($now);
                                        $label = $dayName($d['date'], 'l, j M').': '.($isDone ? __('status.session.completed') : $st->label()).($st->isManual() || $h <= 0 ? '' : ', '.__('today.hours_value', ['hours' => $num($h)]));
                                    @endphp
                                    <li>
                                        <a data-cal-day href="{{ route('dev.screens.schedule', $keep + ['date' => $d['date']->toDateString(), 'court' => $cid]) }}"
                                            @if ($isToday) aria-current="date" @endif aria-label="{{ $label }}" title="{{ $label }}"
                                            data-detail-url="{{ route('dev.screens.today.day', $keep + ['date' => $d['date']->toDateString(), 'court' => $cid]) }}"
                                            class="gg-press flex h-9 w-full items-center justify-center">
                                            <span class="relative flex size-8 items-center justify-center rounded-full text-[13px] font-semibold {{ $calStyle[$isDone ? 'done' : $st->value] }}">
                                                {{ $d['date']->day }}
                                                @if ($st === \App\Domain\Display\Enums\CourtDayStatus::Maintenance)
                                                    <x-ui.icon name="triangle-alert" class="absolute -top-2 -right-2 size-4 rounded-full bg-warning-bg text-warning-text" />
                                                @endif
                                                @if ($isToday)
                                                    <span class="absolute bottom-0.5 left-1/2 size-1 -translate-x-1/2 rounded-full bg-current" aria-hidden="true"></span>
                                                @endif
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                    </div>
                </div>

                <ul class="mt-auto flex flex-wrap gap-1.5 border-t border-border pt-4 text-xs text-muted" aria-label="{{ __('today.legend') }}">
                    @foreach (\App\Domain\Display\Enums\CourtDayStatus::cases() as $case)
                        <li class="flex items-center gap-1.5 rounded-full bg-surface-2 px-2 py-1">
                            <span class="size-3 shrink-0 rounded-full {{ $calStyle[$case->value] }}" aria-hidden="true"></span>{{ $case->label() }}
                        </li>
                    @endforeach
                    <li class="flex items-center gap-1.5 rounded-full bg-surface-2 px-2 py-1"><span class="size-3 shrink-0 rounded-full {{ $calStyle['done'] }}" aria-hidden="true"></span>{{ __('status.session.completed') }}</li>
                    <li class="flex items-center gap-1.5 rounded-full bg-surface-2 px-2 py-1"><span class="size-1.5 shrink-0 rounded-full bg-strong" aria-hidden="true"></span>{{ __('today.cal_today') }}</li>
                </ul>
                <x-ui.prototype-note>{{ __('today.cal_proto_note') }}</x-ui.prototype-note>
            </section>

            {{-- Sesi per jam: satu titik = satu sesi; jam ramai berwarna penuh, jam lain pudar --}}
            <section aria-labelledby="t-chart" class="{{ $card }} md:[grid-area:hour] xl:h-[39rem]">
                <header class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="t-chart" class="{{ $title }}">{{ __('today.chart_title') }}</h2>
                        @if ($peaks)
                            <p class="mt-2 flex flex-wrap items-baseline gap-x-3 text-text">{{ __('today.peak') }}
                                <span class="tabular font-display text-xl font-bold text-primary">{{ collect($peaks)->map(fn ($p) => $hourLabel($p['from']).'–'.$hourLabel($p['to']))->join(', ') }}</span>
                            </p>
                        @endif
                    </div>
                    <a href="{{ route('dev.screens.schedule', $keep) }}" aria-label="{{ __('today.open_schedule') }}" class="{{ $roundLink }}"><x-ui.icon name="chevron-right" class="size-5" /></a>
                </header>
                <p id="t-chart-desc" class="sr-only">{{ __('today.chart_desc') }}</p>
                {{-- Tampilan grafik atau tabel dalam kartu yang sama; tombol di bawah menukar keduanya (data-view-switch di app.js). --}}
                <div data-view-switch class="flex flex-1 flex-col gap-3">
                    {{-- Dua sisi kartu: grafik (depan) dan rincian (belakang). Saklar di bawah memutar isi 180° (gg-flip); sisi yang tidak tampil di-inert. --}}
                    <div class="gg-flip flex min-h-0 flex-1 flex-col">
                        <div data-flip-inner data-flipped="false" class="gg-flip-inner flex-1">
                    <div id="t-chart-view" data-view="chart" class="gg-flip-face flex flex-col gap-3">
                    <div role="img" aria-labelledby="t-chart t-chart-desc" class="flex flex-1 flex-col gap-2">
                        {{-- Area titik memenuhi tinggi kartu: satu sesi = satu kapsul; tinggi kapsul = tinggi area dibagi sesi tertinggi, lebar mengikuti kolom jam (tanpa angka tetap). --}}
                        <div class="relative flex-1" style="min-height: {{ $dotMax * 1.875 }}rem" aria-hidden="true">
                            @foreach ([0, 0.5, 1] as $line)
                                <span class="absolute inset-x-0 border-t border-dashed border-border" style="bottom: {{ $line * 100 }}%"></span>
                            @endforeach
                            <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ count($hours) }}, minmax(0, 1fr))">
                                @foreach ($hours as $hour => $count)
                                    @php $isPeak = collect($peaks)->contains(fn ($p) => $hour >= $p['from'] && $hour < $p['to']); @endphp
                                    <div class="flex flex-col-reverse items-center" title="{{ __('today.chart_tooltip', ['hour' => $hourLabel($hour), 'count' => $count]) }}">
                                        {{-- Warna menurut status sesi: selesai = kuning penuh; sesi lain = hijau di jam ramai, hijau pudar di jam lain. --}}
                                        @foreach ($hourSessions[$hour] as $session)
                                            <span class="flex w-full shrink-0 items-center justify-center" style="height: {{ 100 / $dotMax }}%">
                                                <span class="block h-[80%] w-[70%] max-w-7 shrink-0 rounded-full {{ $session['status'] === \App\Domain\Booking\Enums\SessionStatus::Completed ? 'bg-gold ring-1 ring-inset ring-on-gold/30' : ($isPeak ? 'bg-primary' : 'bg-primary/20') }}"></span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="tabular grid text-center text-xs text-muted" style="grid-template-columns: repeat({{ count($hours) }}, minmax(0, 1fr))" aria-hidden="true">
                            @foreach ($hours as $hour => $count)
                                @php $isNow = $nowHour === $hour; @endphp
                                <span class="{{ $isNow ? 'font-bold text-strong' : '' }}">{{ $loop->index % 2 === 0 || $isNow ? sprintf('%02d', $hour) : '' }}</span>
                            @endforeach
                        </div>
                    </div>
                    @if ($nowHour !== null)
                        <p class="text-xs text-muted">{{ __('today.chart_tooltip', ['hour' => $hourLabel($nowHour), 'count' => $hours[$nowHour] ?? 0]) }} ({{ __('today.now') }})</p>
                    @endif
                    <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted" aria-label="{{ __('today.legend') }}">
                        <li class="flex items-center gap-1.5"><span class="h-3 w-2 rounded-full bg-gold ring-1 ring-inset ring-on-gold/30" aria-hidden="true"></span>{{ __('today.legend_done') }}</li>
                        <li class="flex items-center gap-1.5"><span class="h-3 w-2 rounded-full bg-primary" aria-hidden="true"></span>{{ __('today.legend_peak') }}</li>
                        <li class="flex items-center gap-1.5"><span class="h-3 w-2 rounded-full bg-primary/20" aria-hidden="true"></span>{{ __('today.legend_other') }}</li>
                    </ul>
                    </div>
                    <div id="t-chart-table" data-view="table" data-back data-pager data-pager-page-label="{{ trim(__('today.pager_page', ['n' => ''])) }}" class="gg-flip-face gg-flip-back @container flex flex-col gap-3" inert aria-hidden="true">
                        {{-- Rincian per jam: halaman berisi 4 kartu (2 kolom) bila area cukup lebar, 2 kartu bila sempit; diatur JS (data-pager).
                             Tiap kartu memuat paling banyak 2 sesi, sisanya "+n sesi lainnya". Kartu dibuka sebagai modal Detail jam (data-hour-detail),
                             tanpa JS tautannya membuka layar Jadwal. Halaman awal memuat jam sekarang. --}}
                        <ol aria-label="{{ __('today.chart_title') }}" class="grid flex-1 auto-rows-fr grid-cols-[minmax(0,1fr)] gap-2 @xl:grid-cols-[repeat(2,minmax(0,1fr))]">
                            @foreach ($hours as $hour => $count)
                                @php
                                    $count = $hours[$hour];
                                    $isPeakHour = collect($peaks)->contains(fn ($p) => $hour >= $p['from'] && $hour < $p['to']);
                                    $isNowHour = $nowHour === $hour;
                                    $shown = array_slice($hourSessions[$hour], 0, 2);
                                @endphp
                                <li data-pager-item @if ($isNowHour) data-pager-now @endif class="min-w-0">
                                    <a href="{{ route('dev.screens.schedule', $keep) }}" data-hour-detail data-dialog-title="{{ __('today.hour_detail') }}" data-detail-url="{{ route('dev.screens.today.hour', $keep + ['hour' => $hour]) }}"
                                        class="gg-press flex h-full min-w-0 cursor-pointer flex-col gap-2.5 rounded-lg border bg-surface-2/60 p-3 hover:bg-surface-2 {{ $isNowHour ? 'border-primary ring-1 ring-primary' : 'border-border' }}">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                                <span class="tabular font-display text-base font-bold text-strong">{{ $hourLabel($hour) }}–{{ $hourLabel($hour + 1) }}</span>
                                                @if ($isNowHour)<x-ui.badge tone="success">{{ ucfirst(__('today.now')) }}</x-ui.badge>@elseif ($isPeakHour)<x-ui.badge tone="accent">{{ __('today.hour_peak') }}</x-ui.badge>@endif
                                            </span>
                                            <span class="tabular shrink-0 rounded-full bg-surface px-2.5 py-0.5 text-sm font-semibold text-strong ring-1 ring-border">{{ trans_choice('today.sessions_count', $count, ['count' => $count]) }}</span>
                                        </span>
                                        @if ($shown)
                                            <span class="flex flex-col divide-y divide-border">
                                                @foreach ($shown as $s)
                                                    <span class="flex gap-2.5 py-1.5 text-sm first:pt-0 last:pb-0">
                                                        {{-- Bilah warna = warna kapsul di grafik: selesai kuning, sesi lain hijau (jam ramai) atau hijau pudar. --}}
                                                        <span class="w-1.5 shrink-0 self-stretch rounded-full {{ $s['status'] === \App\Domain\Booking\Enums\SessionStatus::Completed ? 'bg-gold ring-1 ring-inset ring-on-gold/30' : ($isPeakHour ? 'bg-primary' : 'bg-primary/20') }}" aria-hidden="true"></span>
                                                        <span class="flex min-w-0 flex-1 flex-col gap-0.5">
                                                            <span class="flex items-center gap-2">
                                                                <span class="shrink-0 rounded-md bg-surface px-1.5 py-0.5 text-xs font-semibold text-strong ring-1 ring-border">{{ $courtNames[$s['court_id']] ?? '' }}</span>
                                                                <span class="min-w-0 flex-1 truncate font-semibold text-strong">{{ $s['participant'] }}</span>
                                                                <span class="shrink-0 text-xs text-muted">{{ __('today.detail_people', ['count' => 1 + $s['extra']]) }}</span>
                                                            </span>
                                                            <span class="truncate text-xs text-muted"><span class="tabular">{{ $s['start'] }}–{{ $s['end'] }}</span> · {{ $s['class'] }}<span class="sr-only"> · {{ $s['status']->label() }}</span></span>
                                                        </span>
                                                    </span>
                                                @endforeach
                                            </span>
                                            @if ($count > count($shown))
                                                <span class="text-xs font-semibold text-muted">{{ __('today.detail_more', ['count' => $count - count($shown)]) }}</span>
                                            @endif
                                        @else
                                            <span class="text-sm text-muted">{{ __('today.hour_empty') }}</span>
                                        @endif
                                        <span class="sr-only">{{ __('today.hour_open', ['hour' => $hourLabel($hour)]) }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>

                        <ul class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-muted" aria-label="{{ __('today.legend') }}">
                            <li class="flex items-center gap-1.5"><span class="h-3 w-1.5 rounded-full bg-gold ring-1 ring-inset ring-on-gold/30" aria-hidden="true"></span>{{ __('today.legend_done') }}</li>
                            <li class="flex items-center gap-1.5"><span class="h-3 w-1.5 rounded-full bg-primary" aria-hidden="true"></span>{{ __('today.legend_peak') }}</li>
                            <li class="flex items-center gap-1.5"><span class="h-3 w-1.5 rounded-full bg-primary/20" aria-hidden="true"></span>{{ __('today.legend_other') }}</li>
                        </ul>
                        <nav data-pager-nav aria-label="{{ __('today.pager_label') }}" class="flex items-center justify-center gap-1">
                            <button type="button" data-pager-go="prev" aria-label="{{ __('today.pager_prev') }}" class="gg-press inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-strong hover:bg-surface-2 disabled:cursor-not-allowed disabled:opacity-40"><x-ui.icon name="chevron-left" class="size-5" /></button>
                            <span data-pager-numbers class="flex items-center gap-1"></span>
                            <button type="button" data-pager-go="next" aria-label="{{ __('today.pager_next') }}" class="gg-press inline-flex size-10 cursor-pointer items-center justify-center rounded-full text-strong hover:bg-surface-2 disabled:cursor-not-allowed disabled:opacity-40"><x-ui.icon name="chevron-right" class="size-5" /></button>
                        </nav>
                    </div>
                    </div>
                    </div>
                    {{-- Saklar tampilan: label kiri = statistik, kanan = detail sesi; label aktif bergaris bawah, tombol bergeser ke kanan saat detail. --}}
                    <label class="mt-auto flex min-h-11 w-fit cursor-pointer items-center gap-3 self-center text-sm font-semibold select-none">
                        <span data-view-label="chart" data-active="true" class="text-muted underline-offset-4 data-[active=true]:text-strong data-[active=true]:underline">{{ __('today.view_stats') }}</span>
                        <input type="checkbox" role="switch" data-view-toggle aria-label="{{ __('today.view_switch') }}" aria-controls="t-chart-view t-chart-table" class="peer sr-only">
                        <span aria-hidden="true" class="relative h-7 w-14 shrink-0 rounded-full border border-border bg-surface-2 transition-colors duration-300 peer-checked:border-primary peer-checked:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary peer-checked:*:translate-x-7 peer-active:*:scale-95">
                            <span class="absolute top-0.5 left-0.5 size-6 rounded-full bg-surface shadow-sm ring-1 ring-border transition-transform duration-300 ease-(--gg-ease-out)"></span>
                        </span>
                        <span data-view-label="table" data-active="false" class="text-muted underline-offset-4 data-[active=true]:text-strong data-[active=true]:underline">{{ __('today.view_details') }}</span>
                    </label>
                </div>
            </section>

            {{-- Komposisi status sesi hari ini: donat dengan celah antarsegmen, angka dan persen di legenda --}}
            <section aria-labelledby="t-status" class="{{ $card }} md:[grid-area:status] xl:h-[39rem]">
                <header class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="t-status" class="{{ $title }}">{{ __('today.status_title') }}</h2>
                        <p class="text-sm text-muted">{{ __('today.status_sub') }}</p>
                    </div>
                    <a href="{{ route('dev.screens.bookings', $keep) }}" aria-label="{{ __('today.open_bookings') }}" class="{{ $roundLink }}"><x-ui.icon name="chevron-right" class="size-5" /></a>
                </header>
                @php
                    // Cincin aktivitas: satu cincin per status (terbesar di luar), mulai dari jam 12 searah jarum jam; panjang busur = porsi status
                    // terhadap total sesi. Warna menurut status dan Selesai kuning (sama dengan grafik, kalender, dan modal).
                    $stroke = 15;
                    $ringStep = 19;
                    $outer = 86;
                    $statusColor = fn ($status) => $status === \App\Domain\Booking\Enums\SessionStatus::Completed
                        ? ['bg' => 'bg-gold', 'stroke' => 'stroke-gold']
                        : ['bg' => $toneBg[$status->tone()], 'stroke' => $toneStroke[$status->tone()]];
                @endphp
                <div class="flex flex-1 items-center justify-center">
                    <div class="relative aspect-square w-[min(100%,17rem)]">
                        <svg viewBox="0 0 200 200" class="size-full -rotate-90" aria-hidden="true">
                            @foreach ($statusCounts as $i => $row)
                                @php
                                    $r = $outer - $i * $ringStep;
                                    $circ = 2 * M_PI * $r;
                                    $arc = $circ * $row['count'] / $statusTotal;
                                @endphp
                                <circle cx="100" cy="100" r="{{ $r }}" fill="none" class="stroke-surface-2" stroke-width="{{ $stroke }}" />
                                @if ($row['count'] > 0)
                                    <circle cx="100" cy="100" r="{{ $r }}" fill="none" class="gg-ring {{ $statusColor($row['status'])['stroke'] }}" stroke-width="{{ $stroke }}" stroke-linecap="round"
                                        style="--c: {{ round($circ, 2) }}px" stroke-dasharray="{{ round(max(0.01, $arc - $stroke), 2) }} {{ round($circ, 2) }}" stroke-dashoffset="{{ -$stroke / 2 }}" />
                                @endif
                            @endforeach
                        </svg>
                        <p class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="tabular font-display text-3xl leading-none font-medium text-strong">{{ $sessionTotal }}</span>
                            <span class="mt-0.5 text-[11px] text-muted">{{ __('today.status_total') }}</span>
                        </p>
                    </div>
                </div>
                <ul aria-label="{{ __('today.status_title') }}" class="grid grid-cols-2 gap-2">
                    @foreach ($statusCounts as $row)
                        @php $pct = round($row['count'] / $statusTotal * 100); @endphp
                        <li class="flex min-w-0 flex-col gap-2 rounded-lg border border-border bg-surface-2/60 p-3">
                            <p class="flex min-w-0 items-center gap-2 text-sm text-text"><span class="size-2.5 shrink-0 rounded-full {{ $statusColor($row['status'])['bg'] }}" aria-hidden="true"></span><span class="truncate">{{ $row['status']->label() }}</span></p>
                            <p class="tabular flex items-baseline justify-between gap-2">
                                <span class="font-display text-2xl leading-none font-bold text-strong">{{ $row['count'] }} <span class="font-sans text-sm font-medium text-muted">{{ trans_choice('today.sessions_unit', $row['count']) }}</span></span>
                                <span class="text-xs font-semibold text-muted">{{ $pct }}%</span>
                            </p>
                            <span class="h-1 overflow-hidden rounded-full bg-border" aria-hidden="true"><span class="block h-full rounded-full {{ $statusColor($row['status'])['bg'] }}" style="width: {{ $pct }}%"></span></span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Hari tersibuk minggu ini: batang pudar, hari tersibuk emas dengan label nilai, garis putus = rata-rata --}}
            <section aria-labelledby="t-week" class="{{ $card }} md:[grid-area:week]">
                <header class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="t-week" class="{{ $title }}">{{ __('today.week_title') }}</h2>
                        <p class="text-sm text-muted">
                            @if ($weekDelta !== null)
                                {{ __('today.vs_last_week', ['delta' => $signed($weekDelta).'%']) }}
                            @else
                                {{ __('today.week_peak', ['day' => $dayName($busiest['date']), 'count' => $busiest['count']]) }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('dev.screens.schedule', $keep + ['view' => 'week']) }}" aria-label="{{ __('today.open_week') }}" class="{{ $roundLink }}"><x-ui.icon name="chevron-right" class="size-5" /></a>
                </header>
                <p id="t-week-desc" class="sr-only">{{ __('today.week_desc', ['day' => $dayName($busiest['date']), 'count' => $busiest['count']]) }}</p>
                {{-- Dua sisi kartu: grafik batang (depan) dan rincian per hari (belakang), diputar oleh saklar (pola sama dengan "Sesi berjalan per jam"). --}}
                <div data-view-switch class="flex flex-1 flex-col gap-3">
                    <div class="gg-flip flex min-h-0 flex-1 flex-col">
                        <div data-flip-inner data-flipped="false" class="gg-flip-inner flex-1">
                            <div id="t-week-view" data-view="chart" class="gg-flip-face flex flex-col">
                                <div role="img" aria-labelledby="t-week t-week-desc" class="flex flex-1 flex-col gap-2">
                                    <div class="relative min-h-32 flex-1" aria-hidden="true">
                                        <span class="absolute inset-x-0 border-t border-dashed border-muted/60" style="bottom: {{ $weekAvg / $weekMax * 78 }}%"></span>
                                        <div class="absolute inset-0 grid grid-cols-7">
                                            @foreach ($week as $d)
                                                @php $isPeak = $d['date']->equalTo($busiest['date']); @endphp
                                                <div class="flex flex-col items-center justify-end gap-2" title="{{ __('today.week_tooltip', ['day' => $dayName($d['date']), 'count' => $d['count']]) }}">
                                                    @if ($isPeak)
                                                        <span data-peak-day class="tabular relative whitespace-nowrap rounded-md bg-brand-deep px-2 py-1 text-xs font-semibold text-on-brand-deep">
                                                            {{ trans_choice('today.sessions_count', $d['count'], ['count' => $d['count']]) }}
                                                            <span class="absolute -bottom-1 left-1/2 size-2 -translate-x-1/2 rotate-45 bg-brand-deep"></span>
                                                        </span>
                                                    @endif
                                                    <span class="block w-[min(1.75rem,70%)] rounded-full {{ $isPeak ? 'bg-primary' : 'bg-primary/20' }}" style="height: {{ max(4, $d['count'] / $weekMax * 78) }}%"></span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    {{-- Hari dan jumlah sesinya; hari tersibuk diberi pil hijau, hari ini ditebalkan. --}}
                                    <div class="tabular grid grid-cols-7 justify-items-center gap-1 text-center text-xs text-muted" aria-hidden="true">
                                        @foreach ($week as $d)
                                            @php $isPeak = $d['date']->equalTo($busiest['date']); @endphp
                                            <span class="flex w-full flex-col items-center rounded-md px-0.5 py-1 {{ $isPeak ? 'bg-primary text-on-primary' : ($d['date']->isSameDay($now) ? 'font-bold text-strong' : '') }}">
                                                <span>{{ $dayName($d['date'], 'D') }}</span>
                                                <span class="text-sm font-semibold {{ $isPeak ? '' : 'text-strong' }}">{{ $d['count'] }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div id="t-week-table" data-view="table" data-back class="gg-flip-face gg-flip-back flex flex-col justify-center" inert aria-hidden="true">
                                <ol aria-label="{{ __('today.week_title') }}" class="flex flex-col gap-3 text-sm">
                                    @foreach ($week as $d)
                                        @php $isPeak = $d['date']->equalTo($busiest['date']); @endphp
                                        <li class="flex items-center gap-3">
                                            <span class="w-24 shrink-0 whitespace-nowrap {{ $d['date']->isSameDay($now) ? 'font-bold text-strong' : 'text-text' }}">{{ $dayName($d['date'], 'D, j M') }}</span>
                                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-border" aria-hidden="true"><span class="block h-full rounded-full {{ $isPeak ? 'bg-primary' : 'bg-primary/40' }}" style="width: {{ $d['count'] / $weekMax * 100 }}%"></span></span>
                                            <span class="tabular w-7 shrink-0 text-right font-semibold text-strong">{{ $d['count'] }}<span class="sr-only"> {{ trans_choice('today.sessions_unit', $d['count']) }}</span></span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        </div>
                    </div>
                    <label class="mt-auto flex min-h-11 w-fit cursor-pointer items-center gap-3 self-center text-sm font-semibold select-none">
                        <span data-view-label="chart" data-active="true" class="text-muted underline-offset-4 data-[active=true]:text-strong data-[active=true]:underline">{{ __('today.view_stats') }}</span>
                        <input type="checkbox" role="switch" data-view-toggle aria-label="{{ __('today.view_week_switch') }}" aria-controls="t-week-view t-week-table" class="peer sr-only">
                        <span aria-hidden="true" class="relative h-7 w-14 shrink-0 rounded-full border border-border bg-surface-2 transition-colors duration-300 peer-checked:border-primary peer-checked:bg-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary peer-checked:*:translate-x-7 peer-active:*:scale-95">
                            <span class="absolute top-0.5 left-0.5 size-6 rounded-full bg-surface shadow-sm ring-1 ring-border transition-transform duration-300 ease-(--gg-ease-out)"></span>
                        </span>
                        <span data-view-label="table" data-active="false" class="text-muted underline-offset-4 data-[active=true]:text-strong data-[active=true]:underline">{{ __('today.view_days') }}</span>
                    </label>
                </div>
            </section>

            {{-- Court-jam: kartu emas dengan tren 7 hari (hari ini di tengah), garis halus putus-putus dan penanda di hari ini.
                 Garis dipakai karena sumbu X adalah waktu. Tab memilih "semua court" atau satu court; nilai tiap hari tampil di bawah label hari.
                 Persentase utilisasi belum ditampilkan: rumusnya belum ada di BUSINESS_RULES. --}}
            <section aria-labelledby="t-util" class="flex min-w-0 flex-col gap-3 rounded-xl bg-(--gg-hours-bg) p-5 text-(color:--gg-hours-ink) dark:ring-1 dark:ring-(--gg-hours-line)/30 md:[grid-area:util]">
                <h2 id="t-util" class="font-display text-xl font-medium text-(color:--gg-hours-ink)">{{ __('today.court_hours') }}</h2>

                <div data-tabs class="flex flex-1 flex-col gap-3">
                    <div role="tablist" aria-labelledby="t-util" class="grid grid-cols-5 gap-1">
                        @foreach ($hoursSeries as $series)
                            <button type="button" role="tab" id="util-tab-{{ $series['id'] }}" aria-controls="util-panel-{{ $series['id'] }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                                aria-label="{{ $series['name'] ?? __('today.all_courts_label') }}" title="{{ $series['name'] ?? __('today.all_courts_label') }}"
                                class="gg-press inline-flex min-h-11 cursor-pointer items-center justify-center gap-1 rounded-full px-1 text-sm font-semibold aria-selected:bg-(--gg-hours-active) aria-selected:text-(color:--gg-hours-on-active) aria-[selected=false]:bg-(--gg-hours-ink)/10 aria-[selected=false]:text-(color:--gg-hours-ink)">
                                @if ($series['name'])
                                    <x-schedule.court-tab-label :name="$series['name']" />
                                @else
                                    <span class="truncate">{{ __('today.all_courts') }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    @foreach ($hoursSeries as $series)
                        @php
                            $trend = $series['trend'];
                            $tv = array_column($trend, 'hours');
                            $tMin = min($tv);
                            $tSpan = max($tv) - $tMin;
                            $vw = 280;
                            $vh = 80;
                            $n = count($tv);
                            // Titik di tengah kolom hari; tinggi 16–64 agar penanda tidak terpotong. Skala per seri.
                            $pts = [];
                            foreach ($tv as $i => $v) {
                                $pts[] = [($i + 0.5) * $vw / $n, $tSpan > 0 ? 64 - ($v - $tMin) / $tSpan * 48 : 40];
                            }
                            // Kurva halus (Catmull-Rom ke Bezier), y dijepit agar tidak keluar bingkai.
                            $clampY = fn ($y) => max(6, min($vh - 6, $y));
                            $path = sprintf('M%.1f %.1f', $pts[0][0], $pts[0][1]);
                            for ($i = 0; $i < $n - 1; $i++) {
                                $p0 = $pts[max(0, $i - 1)];
                                $p1 = $pts[$i];
                                $p2 = $pts[$i + 1];
                                $p3 = $pts[min($n - 1, $i + 2)];
                                $path .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f',
                                    $p1[0] + ($p2[0] - $p0[0]) / 6, $clampY($p1[1] + ($p2[1] - $p0[1]) / 6),
                                    $p2[0] - ($p3[0] - $p1[0]) / 6, $clampY($p2[1] - ($p3[1] - $p1[1]) / 6),
                                    $p2[0], $p2[1]);
                            }
                            // Sorotan bawaan = hari dengan jam tertinggi (yang pertama bila sama); pindah ke hari yang di-hover atau difokus.
                            $peakIdx = (int) array_search(max($tv), $tv);
                        @endphp
                        <div role="tabpanel" id="util-panel-{{ $series['id'] }}" aria-labelledby="util-tab-{{ $series['id'] }}" data-util-panel
                            class="flex flex-1 flex-col gap-3" @unless ($loop->first) hidden @endunless>
                            <p class="tabular font-display text-5xl leading-none font-medium text-(color:--gg-hours-ink)">{{ __('today.hours_value', ['hours' => $num($series['hours'])]) }}</p>
                            <p class="max-w-[28ch] text-sm">{{ __('today.vs_last_weekday', ['delta' => $signed($series['delta']), 'day' => $dayName($now)]) }}</p>

                            {{-- Satu kolom per hari: sel grafik (rasio sama dengan SVG, jadi penanda tepat di titik) dan label.
                                 Sorotan (pita, penanda, pil hari) bawaannya di hari tertinggi dan berpindah mengikuti hover, fokus keyboard, atau ketuk
                                 (aturan CSS .gg-trend). Tooltip nilai muncul di hari itu. Tanpa animasi: dipindai cepat. --}}
                            <ol aria-label="{{ __('today.trend_desc') }}" class="gg-trend tabular relative mt-auto grid text-center text-xs" style="grid-template-columns: repeat({{ $n }}, minmax(0, 1fr))">
                                <svg viewBox="0 0 {{ $vw }} {{ $vh }}" class="pointer-events-none absolute inset-x-0 top-0 block h-auto w-full overflow-visible" aria-hidden="true">
                                    <path d="{{ $path }}" fill="none" class="stroke-(--gg-hours-line)" stroke-width="3" stroke-linecap="round" stroke-dasharray="0.1 7" />
                                </svg>
                                @foreach ($trend as $i => $d)
                                    @php
                                        $topPct = $pts[$i][1] / $vh * 100;
                                        $tipX = $i === 0 ? 'left-0' : ($i === $n - 1 ? 'right-0' : 'left-1/2 -translate-x-1/2');
                                    @endphp
                                    <li data-trend-point @if ($i === $peakIdx) data-peak @endif tabindex="0" class="group relative flex flex-col items-center rounded-md outline-offset-2 outline-(--gg-hours-ink) hover:z-20 focus:z-20 focus-visible:outline-2">
                                        <span class="relative block w-full rounded-md" style="aspect-ratio: {{ $vw / $n }} / {{ $vh }}" aria-hidden="true">
                                            <span class="gg-trend-band absolute inset-0 rounded-md bg-linear-to-b from-(--gg-hours-line)/0 to-(--gg-hours-line)/20"></span>
                                            {{-- Penanda digambar dengan skala SVG yang sama dengan garis --}}
                                            <svg viewBox="0 0 {{ $vw / $n }} {{ $vh }}" class="gg-trend-ring absolute inset-0 size-full overflow-visible">
                                                <circle cx="{{ $vw / $n / 2 }}" cy="{{ $pts[$i][1] }}" r="7" class="fill-(--gg-hours-bg) stroke-(--gg-hours-line)" stroke-width="3" />
                                            </svg>
                                            <span class="pointer-events-none absolute {{ $tipX }} hidden -translate-y-[calc(100%+1.625rem)] whitespace-nowrap rounded-md bg-(--gg-hours-active) px-2 py-1 text-left text-xs leading-tight font-semibold text-(color:--gg-hours-on-active) group-hover:block group-focus:block" style="top: {{ $topPct }}%">
                                                <span class="block font-normal">{{ $dayName($d['date'], 'D, j M') }}</span>
                                                {{ __('today.hours_value', ['hours' => $num($d['hours'])]) }}
                                            </span>
                                        </span>
                                        <span class="gg-trend-pill mt-1 flex flex-col items-center rounded-md px-1.5 py-1">
                                            <span aria-hidden="true">{{ $dayName($d['date'], 'D') }}</span>
                                            <span class="text-sm font-semibold" aria-hidden="true">{{ $num($d['hours']) }}</span>
                                        </span>
                                        <span class="sr-only">{{ $dayName($d['date'], 'l, j M') }}{{ $d['today'] ? ' ('.__('today.trend_today').')' : '' }}: {{ __('today.hours_value', ['hours' => $num($d['hours'])]) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>

                <a href="{{ route('dev.screens.schedule', $keep) }}" class="gg-press flex min-h-11 items-center justify-between gap-2 border-t border-(--gg-hours-ink)/40 pt-3 font-display text-lg font-medium text-(color:--gg-hours-ink)">
                    {{ __('today.open_schedule') }}<x-ui.icon name="chevron-right" class="size-5" />
                </a>
            </section>
        </div>
    </div>
    {{-- Modal detail hari: isi diambil lewat fetch dari dev.screens.today.day. Tanpa JS, tautan hari tetap membuka layar Jadwal. --}}
    <x-ui.dialog id="court-day-dialog" variant="drawer" :title="__('today.day_detail')" class="gg-dialog-day" data-error="{{ __('today.day_error') }}">
        <div data-court-day-body aria-live="polite"></div>
        <template data-court-day-skeleton>
            <div class="flex flex-col gap-4" role="status">
                <span class="sr-only">{{ __('today.day_loading') }}</span>
                <x-ui.skeleton class="h-9 w-3/4" />
                <x-ui.skeleton class="h-16" />
                <x-ui.skeleton class="h-3" />
                <x-ui.skeleton class="h-20" />
                <x-ui.skeleton class="h-20" />
            </div>
        </template>
    </x-ui.dialog>
</x-layouts.app>
