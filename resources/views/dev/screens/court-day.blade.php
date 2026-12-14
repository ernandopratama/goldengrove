@php
    use App\Domain\Booking\Enums\SessionStatus;
    use App\Support\Demo\ScheduleFixture;

    /*
     * Potongan HTML isi modal detail hari di kartu "Jadwal court" (bukan halaman penuh; diambil lewat fetch).
     * Perawatan dan Libur adalah contoh fiktif (OQ-39): sesi tidak ditampilkan untuk keduanya.
     * Tata letak mengikuti lebar modal (container query): ringkasan satu kartu di atas, daftar sesi di bawahnya.
     * Hanya data yang bisa diturunkan dari sesi: okupansi = jam terpakai / kapasitas, celah = jarak antarsesi aktif.
     */
    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $num = fn (float $x) => number_format($x, fmod($x, 1) === 0.0 ? 0 : 1, $locale === 'id' ? ',' : '.', '');
    $clock = fn (int $m) => sprintf('%02d.%02d', intdiv($m, 60), $m % 60);
    $tone = ['available' => 'neutral', 'partial' => 'success', 'full' => 'info', 'maintenance' => 'warning', 'holiday' => 'danger'];
    $span = ScheduleFixture::CLOSE_MINUTE - ScheduleFixture::OPEN_MINUTE;
    $showSessions = ! $status->isManual();
    // Hari lampau yang punya sesi = Selesai (sama dengan kalender).
    $isDone = $date->lt(\Carbon\CarbonImmutable::today()) && in_array($status, [\App\Domain\Display\Enums\CourtDayStatus::Partial, \App\Domain\Display\Enums\CourtDayStatus::Full], true);
    $occupancy = $capacity > 0 ? (int) round($hours / $capacity * 100) : 0;
    $doneCount = count(array_filter($sessions, fn ($s) => $s['status'] === SessionStatus::Completed));
    $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    $scheduleUrl = route('dev.screens.schedule', $keep + ['date' => $date->toDateString(), 'court' => $court['id']]);

    // Daftar gabungan menurut jam mulai: sesi dan slot kosong.
    $rows = collect($sessions)->map(fn ($s) => ['type' => 'session', 'at' => $s['start_minute'], 's' => $s])
        ->concat(collect($gaps)->map(fn ($g) => ['type' => 'gap', 'at' => $g['start_minute'], 'g' => $g]))
        ->sortBy('at')->values();
@endphp

<div data-court-day class="@container flex flex-col gap-4">
    {{-- Kartu ringkasan --}}
    <section aria-labelledby="court-day-date" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 @3xl:p-5">
        <header class="flex flex-col gap-3 @3xl:flex-row @3xl:items-start @3xl:justify-between">
            <div class="flex min-w-0 flex-col gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($isDone)
                        <x-ui.badge tone="gold" icon="circle-check" class="ring-1 ring-inset ring-on-gold/30">{{ __('status.session.completed') }}</x-ui.badge>
                    @else
                        <x-ui.badge :tone="$tone[$status->value]">{{ $status->label() }}</x-ui.badge>
                    @endif
                    <span class="inline-flex items-center gap-1.5 text-sm text-muted"><x-ui.icon name="land-plot" class="size-4 shrink-0" />{{ $court['name'] }}</span>
                </div>
                <h3 id="court-day-date" class="font-display text-2xl leading-tight font-medium text-strong @3xl:text-3xl">{{ $date->locale($locale)->translatedFormat('l, j F Y') }}</h3>
            </div>

            {{-- Ganti court tanpa menutup modal: tautan biasa ke Jadwal bila JS mati. --}}
            <nav aria-label="{{ __('today.day_courts') }}" class="flex gap-1 rounded-lg bg-surface-2 p-1 @3xl:shrink-0">
                @foreach ($courts as $c)
                    @php $isCurrent = $c['id'] === $court['id']; @endphp
                    <a href="{{ route('dev.screens.schedule', $keep + ['date' => $date->toDateString(), 'court' => $c['id']]) }}"
                        data-day-court data-detail-url="{{ route('dev.screens.today.day', $keep + ['date' => $date->toDateString(), 'court' => $c['id']]) }}"
                        @if ($isCurrent) aria-current="true" @endif
                        aria-label="{{ $c['name'] }}"
                        class="gg-press inline-flex min-h-11 flex-1 cursor-pointer items-center justify-center rounded-md px-2 text-sm font-semibold whitespace-nowrap @3xl:min-h-10 @3xl:px-3 {{ $isCurrent ? 'bg-primary text-on-primary' : 'text-text hover:bg-surface' }}">
                        <span class="@3xl:hidden" aria-hidden="true">{{ preg_match('/\d+/', $c['name'], $n) ? $n[0] : $c['name'] }}</span>
                        <span class="hidden @3xl:inline" aria-hidden="true">{{ $c['name'] }}</span>
                    </a>
                @endforeach
            </nav>
        </header>

        {{-- Status live court (FR-23) hanya untuk hari ini --}}
        @if ($live)
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg bg-surface-2 p-3 text-sm">
                <span class="font-semibold text-strong">{{ __('today.day_now') }}</span>
                <x-ui.status-badge :status="$live['status']" />
                <span class="min-w-0 text-text">
                    @if ($live['now'])
                        <span class="tabular">{{ $live['now']['time'] }}</span>, {{ $live['now']['name'] }}
                    @elseif ($live['next'])
                        {{ __('ui.court.next') }} <span class="tabular">{{ $live['next']['time'] }}</span>, {{ $live['next']['name'] }}
                    @else
                        {{ __('ui.court.none') }}
                    @endif
                </span>
            </p>
        @endif

        @if ($showSessions)
            <dl class="grid grid-cols-2 gap-2 @3xl:grid-cols-4 @3xl:gap-3">
                <div class="rounded-lg bg-surface-2 p-3">
                    <dt class="text-xs text-muted">{{ __('today.day_stat_used') }}</dt>
                    <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ $num($hours) }} <span class="text-sm font-medium text-muted">{{ __('today.hours_unit') }}</span></dd>
                </div>
                <div class="rounded-lg bg-surface-2 p-3">
                    <dt class="text-xs text-muted">{{ __('today.day_stat_free') }}</dt>
                    <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ $num(max(0, $capacity - $hours)) }} <span class="text-sm font-medium text-muted">{{ __('today.hours_unit') }}</span></dd>
                    <dd class="mt-0.5 text-xs text-muted">{{ trans_choice('today.day_gaps', count($gaps), ['count' => count($gaps)]) }}</dd>
                </div>
                <div class="rounded-lg bg-surface-2 p-3">
                    <dt class="text-xs text-muted">{{ __('today.day_stat_sessions') }}</dt>
                    <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ count($active) }} <span class="text-sm font-medium text-muted">{{ __('today.day_sessions_unit') }}</span></dd>
                </div>
                <div class="rounded-lg bg-surface-2 p-3">
                    <dt class="flex items-baseline justify-between gap-2 text-xs text-muted">
                        <span>{{ __('today.day_occupancy') }}</span>
                        <span class="tabular font-display text-base font-bold text-strong">{{ $occupancy }}%</span>
                    </dt>
                    <dd class="mt-2.5">
                        <div role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $occupancy }}" aria-label="{{ __('today.day_occupancy') }}" class="h-2 overflow-hidden rounded-full bg-border">
                            <div class="h-full rounded-full bg-primary" style="width: {{ $occupancy }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-muted">{{ __('today.day_capacity', ['hours' => $num($capacity)]) }}</p>
                    </dd>
                </div>
            </dl>

            {{-- Garis waktu: satu warna, celah 2 px antarsesi. Jam pasti ada di daftar sesi dan di tooltip segmen. --}}
            <div>
                <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-text"><x-ui.icon name="clock" class="size-3.5 shrink-0" />{{ __('today.day_timeline', ['from' => '06.00', 'to' => '22.00']) }}</p>
                <div class="relative h-3 overflow-hidden rounded-full bg-surface-2">
                    @foreach ($active as $s)
                        <span class="absolute inset-y-0 border-e-2 border-surface-2 bg-primary" title="{{ $s['start'] }}–{{ $s['end'] }}"
                            style="left: {{ ($s['start_minute'] - ScheduleFixture::OPEN_MINUTE) / $span * 100 }}%; width: {{ ($s['end_minute'] - $s['start_minute']) / $span * 100 }}%"></span>
                    @endforeach
                </div>
                <div aria-hidden="true" class="tabular mt-1 flex justify-between text-xs text-muted">
                    @foreach ([6, 8, 10, 12, 14, 16, 18, 20, 22] as $h)
                        <span @class(['hidden @md:inline' => $h % 4 !== 2])>{{ sprintf('%02d', $h) }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <x-ui.prototype-note>{{ __('today.day_manual_note') }}</x-ui.prototype-note>
        @endif
    </section>

    {{-- Daftar sesi --}}
    @if ($showSessions)
        <section aria-labelledby="court-day-sessions" class="flex min-w-0 flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 id="court-day-sessions" class="flex items-center gap-2 font-display text-lg font-medium text-strong">
                    {{ __('today.day_sessions') }}
                    <span class="tabular inline-flex min-w-6 items-center justify-center rounded-full bg-surface-2 px-2 text-sm font-semibold text-text">{{ count($sessions) }}</span>
                </h3>
                @if ($doneCount > 0)
                    <div role="group" aria-label="{{ __('today.day_filter') }}" class="flex gap-1 rounded-lg bg-surface-2 p-1">
                        <button type="button" data-day-filter="all" aria-pressed="true" class="gg-press min-h-9 cursor-pointer rounded-md px-3 text-sm font-semibold aria-pressed:bg-primary aria-pressed:text-on-primary aria-[pressed=false]:text-text">{{ __('today.day_filter_all') }}</button>
                        <button type="button" data-day-filter="completed" aria-pressed="false" class="gg-press min-h-9 cursor-pointer rounded-md px-3 text-sm font-semibold aria-pressed:bg-primary aria-pressed:text-on-primary aria-[pressed=false]:text-text">{{ __('today.day_filter_done') }} ({{ $doneCount }})</button>
                    </div>
                @endif
            </div>

            <ol class="flex flex-col gap-2" data-day-list>
                @forelse ($rows as $row)
                    @if ($row['type'] === 'session')
                        @php $s = $row['s']; @endphp
                        <li data-day-item data-status="{{ $s['status']->value }}" data-session class="{{ $s['status']->isActive() ? '' : 'opacity-70' }}">
                            <div class="@container flex items-center gap-3 rounded-xl border border-border bg-surface p-3 @md:gap-4 @md:p-4">
                                <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-sm font-bold {{ $s['status'] === SessionStatus::Completed ? 'bg-gold text-on-gold' : 'bg-surface-2 text-strong' }}">{{ $initials($s['participant']) }}</span>
                                <div class="flex min-w-0 flex-1 flex-col gap-1 text-sm">
                                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="font-semibold text-strong">{{ $s['participant'] }}@if ($s['extra']) <span class="tabular font-normal text-muted">+{{ $s['extra'] }}</span>@endif</span>
                                        <x-ui.badge tone="accent">{{ $s['class'] }}</x-ui.badge>
                                    </p>
                                    <p class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-muted">
                                        <span class="tabular font-semibold text-text">{{ $s['start'] }}–{{ $s['end'] }}</span>
                                        @if ($s['coach'])
                                            <span class="inline-flex min-w-0 items-center gap-1"><x-ui.icon name="user" class="size-3.5 shrink-0" /><span class="truncate">{{ $s['coach'] }}</span></span>
                                        @endif
                                    </p>
                                </div>
                                @if ($s['status'] === SessionStatus::Completed)
                                    <x-ui.badge tone="gold" :icon="$s['status']->icon()" class="shrink-0 ring-1 ring-inset ring-on-gold/30">{{ $s['status']->label() }}</x-ui.badge>
                                @else
                                    <x-ui.status-badge :status="$s['status']" class="shrink-0" />
                                @endif
                            </div>
                        </li>
                    @else
                        @php $g = $row['g']; @endphp
                        <li data-day-item data-status="gap">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-dashed border-primary/50 bg-surface-2 p-3 @md:px-4">
                                <p class="flex min-w-0 items-center gap-2 text-sm">
                                    <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-primary"></span>
                                    <span class="text-text">{{ __('today.day_gap') }}: <span class="tabular font-semibold text-strong">{{ $clock($g['start_minute']) }}–{{ $clock($g['end_minute']) }}</span></span>
                                </p>
                                <x-ui.button :href="route('dev.screens.booking.create', $keep + ['date' => $date->toDateString(), 'court' => $court['id'], 'start' => $clock($g['start_minute'])])" variant="secondary" icon="plus">{{ __('today.day_add') }}</x-ui.button>
                            </div>
                        </li>
                    @endif
                @empty
                    <li class="rounded-lg border border-dashed border-border p-4 text-sm text-muted">{{ __('today.day_no_sessions') }}</li>
                @endforelse
            </ol>
        </section>
    @endif

    {{-- Bilah bawah tetap terlihat saat isi bergulir --}}
    <div class="sticky -bottom-4 z-10 -mx-5 -mb-4 flex flex-wrap items-center justify-end gap-3 border-t border-border bg-surface px-5 py-3">
        <x-ui.button variant="ghost" data-dialog-close>{{ __('today.day_close') }}</x-ui.button>
        <x-ui.button :href="$scheduleUrl" icon="calendar-days">{{ __('today.day_open_schedule') }}</x-ui.button>
    </div>
</div>
