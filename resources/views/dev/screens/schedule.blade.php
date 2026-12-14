@php
    use App\Domain\Booking\Enums\SessionStatus;
    use App\Support\Demo\ScheduleFixture;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $url = fn (array $params = []) => route('dev.screens.schedule', array_merge($keep, ['date' => $date->toDateString(), 'view' => $view, 'court' => $courtId], $params));
    $bookingUrl = fn (array $params = []) => route('dev.screens.booking.create', array_merge($keep, $params));
    $courtsById = array_column($courts, null, 'id');
    $slots = intdiv(ScheduleFixture::CLOSE_MINUTE - ScheduleFixture::OPEN_MINUTE, ScheduleFixture::SLOT_MINUTES);
    $clock = fn (int $m) => sprintf('%02d.%02d', intdiv($m, 60), $m % 60);
    $step = $view === 'week' ? 7 : 1;
    $ballBoys = ['Rudi', 'Joko', 'Eko']; // fiktif
    // Ringkasan hari (hanya tampilan harian): dihitung dari sesi yang tampil, tanpa angka pembanding.
    $physicalIds = array_column(array_filter($courts, fn ($c) => $c['physical']), 'id');
    $usedMinutes = array_sum(array_map(
        fn ($s) => $s['end_minute'] - $s['start_minute'],
        array_filter($sessions, fn ($s) => $s['status']->isActive() && in_array($s['court_id'], $physicalIds, true)),
    ));
    $capacityHours = count($physicalIds) * intdiv(ScheduleFixture::CLOSE_MINUTE - ScheduleFixture::OPEN_MINUTE, 60);
    $usedHours = round($usedMinutes / 60, 1);
    $usedPercent = $capacityHours > 0 ? min(100, (int) round($usedMinutes / 60 / $capacityHours * 100)) : 0;
@endphp

<x-layouts.app :title="__('schedule.title')" active="schedule" :theme="$theme">
    <x-slot:actions>
        {{-- Di HP tombol ini sudah ada di bottom nav --}}
        <span class="hidden sm:block"><x-ui.button :href="$bookingUrl(['date' => $date->toDateString()])" icon="plus">{{ __('nav.new_booking_long') }}</x-ui.button></span>
    </x-slot:actions>

    <div class="flex flex-col gap-4 px-4 py-4">
        {{-- Kontrol: tampilan, navigasi tanggal --}}
        <div class="flex flex-wrap items-center gap-2">
            <nav aria-label="{{ __('schedule.view') }}" class="inline-flex rounded-md border border-border bg-surface p-0.5 text-sm font-semibold">
                @foreach (['day' => 'view_day', 'week' => 'view_week'] as $value => $key)
                    <a href="{{ $url(['view' => $value]) }}" @if ($view === $value) aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded-[8px] px-4 {{ $view === $value ? 'bg-primary text-on-primary' : 'text-strong hover:bg-surface-2' }}">{{ __('schedule.'.$key) }}</a>
                @endforeach
            </nav>

            <div class="inline-flex items-center gap-1">
                <a href="{{ $url(['date' => $date->subDays($step)->toDateString()]) }}" aria-label="{{ __($view === 'week' ? 'schedule.prev_week' : 'schedule.prev_day') }}"
                    class="gg-press inline-flex size-11 items-center justify-center rounded-md border border-border bg-surface text-strong hover:bg-surface-2">
                    <x-ui.icon name="chevron-left" />
                </a>
                <a href="{{ $url(['date' => $now->toDateString()]) }}"
                    class="gg-press inline-flex min-h-11 items-center rounded-md border border-border bg-surface px-3 text-sm font-semibold text-strong hover:bg-surface-2">{{ __('schedule.today') }}</a>
                <a href="{{ $url(['date' => $date->addDays($step)->toDateString()]) }}" aria-label="{{ __($view === 'week' ? 'schedule.next_week' : 'schedule.next_day') }}"
                    class="gg-press inline-flex size-11 items-center justify-center rounded-md border border-border bg-surface text-strong hover:bg-surface-2">
                    <x-ui.icon name="chevron-right" />
                </a>
            </div>

            <form method="get" action="{{ route('dev.screens.schedule') }}" class="flex items-center gap-2">
                @foreach ($keep + ['view' => $view, 'court' => $courtId] as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label for="schedule-date" class="sr-only">{{ __('schedule.date') }}</label>
                <input id="schedule-date" name="date" type="date" value="{{ $date->toDateString() }}" class="gg-control w-auto">
                <x-ui.button type="submit" variant="secondary">{{ __('schedule.show') }}</x-ui.button>
            </form>
        </div>

        <h2 class="text-xl font-bold">
            @if ($view === 'week')
                {{ __('schedule.week_range', ['start' => $days[0]['date']->locale($locale)->translatedFormat('j M'), 'end' => $days[6]['date']->locale($locale)->translatedFormat('j M Y')]) }}
            @else
                {{ $date->locale($locale)->translatedFormat('l, j F Y') }}
            @endif
        </h2>

        {{-- Tab court: hanya di HP, karena grid penuh tidak muat (FRONTEND_ARCHITECTURE §3) --}}
        <nav aria-label="{{ __('schedule.court_filter') }}" class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:hidden">
            @foreach ($courts as $court)
                <a href="{{ $url(['court' => $court['id']]) }}" @if ($court['id'] === $courtId) aria-current="true" @endif
                    class="gg-chip shrink-0 {{ $court['id'] === $courtId ? '!border-primary !bg-surface-2 !text-strong shadow-[inset_0_0_0_1px_var(--gg-primary)]' : '' }}">
                    <span class="gg-chip-swatch" style="--court: {{ \App\Support\Ui\CourtColor::safe($court['color']) }}" aria-hidden="true"></span>
                    {{ $court['name'] }}
                </a>
            @endforeach
        </nav>

        @if ($view === 'day')
            {{-- Grid harian: court × jam 06.00–22.00, jam sekarang disorot (MVP_SCOPE §4 M04) --}}
            <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_17rem]">
            <div class="min-w-0 max-h-[calc(100dvh-17rem)] overflow-auto overscroll-contain rounded-lg border border-border bg-surface lg:max-h-[calc(100dvh-14rem)]">
                <div class="gg-day-grid" style="--courts: {{ count($courts) }}; --slots: {{ $slots }}">
                    <div class="gg-grid-head gg-grid-time gg-grid-corner" style="--col: 1; --row: 1"></div>
                    @foreach ($courts as $i => $court)
                        @php $count = count(array_filter($sessions, fn ($s) => $s['court_id'] === $court['id'])); @endphp
                        <div class="gg-grid-head relative px-3 pb-2 pt-3" style="--col: {{ $i + 2 }}; --row: 1"
                            data-court="{{ $court['id'] }}" @if ($court['id'] === $courtId) data-selected @endif>
                            <span class="absolute inset-x-0 top-0 h-1" style="background-color: {{ \App\Support\Ui\CourtColor::safe($court['color']) }}" aria-hidden="true"></span>
                            <p class="truncate text-sm font-bold text-strong">{{ $court['name'] }}</p>
                            <p class="text-xs text-muted">{{ trans_choice('schedule.sessions_count', $count, ['count' => $count]) }}</p>
                        </div>
                    @endforeach

                    @for ($s = 0; $s < $slots; $s++)
                        @php
                            $minute = ScheduleFixture::OPEN_MINUTE + $s * ScheduleFixture::SLOT_MINUTES;
                            $currentHour = $nowMinute !== null && intdiv($nowMinute, 60) === intdiv($minute, 60);
                        @endphp
                        <div class="gg-grid-time px-2 text-right" style="--col: 1; --row: {{ $s + 2 }}">
                            @if ($minute % 60 === 0)
                                <span class="tabular relative -top-2 text-xs {{ $currentHour ? 'font-bold text-primary' : 'text-muted' }}">{{ $clock($minute) }}</span>
                            @endif
                        </div>
                        @foreach ($courts as $i => $court)
                            {{-- Slot kosong: ketuk untuk booking dengan court & jam terisi. Disembunyikan dari pembaca layar dan urutan tab (160 tautan per hari); tombol Booking tetap jalur yang aksesibel. --}}
                            <a href="{{ $bookingUrl(['date' => $date->toDateString(), 'court' => $court['id'], 'start' => $clock($minute)]) }}"
                                tabindex="-1" aria-hidden="true" title="{{ __('schedule.add_at', ['court' => $court['name'], 'time' => $clock($minute)]) }}"
                                class="gg-slot {{ $currentHour ? 'bg-surface-2/50' : '' }}" @if ($s % 2 === 1) data-hour @endif
                                style="--col: {{ $i + 2 }}; --row: {{ $s + 2 }}"
                                data-court="{{ $court['id'] }}" @if ($court['id'] === $courtId) data-selected @endif></a>
                        @endforeach
                    @endfor

                    @foreach ($sessions as $session)
                        @php
                            $col = array_search($session['court_id'], array_column($courts, 'id')) + 2;
                            $row = intdiv($session['start_minute'] - ScheduleFixture::OPEN_MINUTE, ScheduleFixture::SLOT_MINUTES) + 2;
                            $span = intdiv($session['end_minute'] - $session['start_minute'], ScheduleFixture::SLOT_MINUTES);
                        @endphp
                        <a href="#session-{{ $session['id'] }}" data-dialog-open="session-{{ $session['id'] }}"
                            class="gg-press relative z-1 min-w-0 p-0.5" style="--col: {{ $col }}; --row: {{ $row }} / span {{ $span }}"
                            data-court="{{ $session['court_id'] }}" @if ($session['court_id'] === $courtId) data-selected @endif>
                            <x-schedule.session-block :participant="$session['participant']" :extra="$session['extra']"
                                :class-label="$session['class']" :coach="$session['coach']" :end="$session['end']" :type="$session['type']"
                                :court-color="$courtsById[$session['court_id']]['color']" :status="$session['status']" :compact="$span <= 2" />
                        </a>
                    @endforeach

                    @if ($nowMinute !== null && $nowMinute >= ScheduleFixture::OPEN_MINUTE && $nowMinute < ScheduleFixture::CLOSE_MINUTE)
                        @php $offset = $nowMinute - ScheduleFixture::OPEN_MINUTE; @endphp
                        <div class="gg-now-line" role="img" aria-label="{{ __('schedule.now', ['time' => $clock($nowMinute)]) }}"
                            style="--col: 2 / -1; --row: {{ intdiv($offset, ScheduleFixture::SLOT_MINUTES) + 2 }}; margin-top: calc(var(--slot) * {{ round(($offset % ScheduleFixture::SLOT_MINUTES) / ScheduleFixture::SLOT_MINUTES, 3) }})"></div>
                    @endif
                </div>
            </div>

            {{-- Ringkasan hari: hanya xl ke atas; di layar kecil grid mengambil seluruh lebar. --}}
            <section aria-labelledby="day-summary" class="hidden flex-col gap-4 rounded-lg border border-border bg-surface p-4 xl:flex">
                <h3 id="day-summary" class="font-display text-lg font-bold text-strong">{{ __('schedule.summary.title') }}</h3>
                <div>
                    <p class="text-sm text-muted">{{ __('schedule.summary.used') }}</p>
                    <p class="tabular font-display text-3xl font-bold text-strong">{{ $usedHours }} <span class="text-base font-semibold text-muted">{{ __('schedule.summary.hours') }}</span></p>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $usedPercent }}" aria-label="{{ __('schedule.summary.used') }}">
                        <div class="h-full rounded-full bg-primary" style="width: {{ $usedPercent }}%"></div>
                    </div>
                    <p class="tabular mt-1 text-sm text-muted">{{ __('schedule.summary.of', ['percent' => $usedPercent, 'capacity' => $capacityHours]) }}</p>
                </div>
                <div>
                    <p class="mb-2 text-sm text-muted">{{ __('schedule.summary.by_status') }}</p>
                    <ul class="flex flex-col gap-2">
                        @foreach (SessionStatus::cases() as $case)
                            <li class="flex items-center justify-between gap-2">
                                <x-ui.status-badge :status="$case" />
                                <span class="tabular font-semibold text-strong">{{ count(array_filter($sessions, fn ($s) => $s['status'] === $case)) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <x-ui.button :href="$bookingUrl(['date' => $date->toDateString()])" icon="plus">{{ __('nav.new_booking_long') }}</x-ui.button>
            </section>
            </div>
        @else
            {{-- Grid mingguan: hari × court; ketuk sesi atau hari untuk membuka tampilan harian --}}
            <div class="gg-week overflow-x-auto rounded-lg border border-border bg-surface">
                <div class="grid min-w-0 grid-cols-[5.5rem_minmax(0,1fr)] md:min-w-[calc(7rem+var(--courts)*9rem)] md:grid-cols-[7rem_repeat(var(--courts),minmax(0,1fr))]" style="--courts: {{ count($courts) }}">
                    <div class="border-b border-r border-border bg-surface-2"></div>
                    @foreach ($courts as $court)
                        <div class="relative border-b border-r border-border bg-surface-2 px-3 pb-2 pt-3 text-sm font-bold text-strong"
                            data-court="{{ $court['id'] }}" @if ($court['id'] === $courtId) data-selected @endif>
                            <span class="absolute inset-x-0 top-0 h-1" style="background-color: {{ \App\Support\Ui\CourtColor::safe($court['color']) }}" aria-hidden="true"></span>
                            {{ $court['name'] }}
                        </div>
                    @endforeach

                    @foreach ($days as $day)
                        @php $isToday = $day['date']->isSameDay($now); @endphp
                        <a href="{{ $url(['date' => $day['date']->toDateString(), 'view' => 'day']) }}"
                            aria-label="{{ __('schedule.open_day', ['date' => $day['date']->locale($locale)->translatedFormat('l, j F')]) }}"
                            @if ($isToday) aria-current="date" @endif
                            class="flex flex-col border-b border-r border-border px-3 py-2 hover:bg-surface-2 {{ $isToday ? 'bg-surface-2' : '' }}">
                            <span class="text-xs font-semibold uppercase text-muted">{{ $day['date']->locale($locale)->translatedFormat('D') }}</span>
                            <span class="tabular font-display text-xl font-bold {{ $isToday ? 'text-primary' : 'text-strong' }}">{{ $day['date']->format('j') }}</span>
                        </a>
                        @foreach ($courts as $court)
                            @php $items = array_values(array_filter($day['sessions'], fn ($s) => $s['court_id'] === $court['id'])); @endphp
                            <div class="flex min-w-0 flex-col gap-1 border-b border-r border-border p-1.5"
                                data-court="{{ $court['id'] }}" @if ($court['id'] === $courtId) data-selected @endif>
                                @forelse ($items as $item)
                                    @php $cancelled = $item['status'] === SessionStatus::Cancelled; @endphp
                                    <a href="{{ $url(['date' => $day['date']->toDateString(), 'view' => 'day', 'court' => $court['id']]) }}"
                                        class="flex min-h-8 min-w-0 items-center gap-1.5 rounded-sm px-1.5 text-xs hover:bg-surface-2 {{ $cancelled ? 'text-muted line-through' : 'text-text' }}">
                                        <span class="tabular shrink-0 font-semibold">{{ $item['start'] }}</span>
                                        <span class="min-w-0 truncate">{{ $item['participant'] }}</span>
                                        @if ($item['extra'] > 0)<span class="shrink-0 text-muted">+{{ $item['extra'] }}</span>@endif
                                    </a>
                                @empty
                                    <span class="px-1.5 py-1 text-xs text-muted">{{ __('schedule.no_sessions') }}</span>
                                @endforelse
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Keterangan: warna court selalu bersama nama, jenis sesi dengan ikon + teks (DESIGN_SYSTEM §2.3) --}}
        <details class="rounded-lg border border-border bg-surface px-4 py-3 text-sm">
            <summary class="cursor-pointer font-semibold text-strong">{{ __('schedule.legend') }}</summary>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
                @foreach ($courts as $court)
                    <span class="inline-flex items-center gap-2"><span class="gg-chip-swatch" style="--court: {{ \App\Support\Ui\CourtColor::safe($court['color']) }}" aria-hidden="true"></span>{{ $court['name'] }}</span>
                @endforeach
                @foreach (['rental' => 'land-plot', 'coaching' => 'user-round-check', 'academy' => 'graduation-cap'] as $type => $icon)
                    <span class="inline-flex items-center gap-2"><x-ui.icon :name="$icon" class="size-4 text-muted" />{{ __('ui.session_type.'.$type) }}</span>
                @endforeach
            </div>
        </details>
    </div>

    {{-- Panel detail sesi + ubah status (FR-24). Prototipe: tidak menyimpan. --}}
    @foreach ($sessions as $session)
        @php $sid = $session['id']; @endphp
        <x-ui.dialog id="session-{{ $sid }}" variant="drawer" :title="__('schedule.detail.title')">
            <div class="flex flex-col gap-5">
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                    <dt class="text-muted">{{ __('schedule.detail.code') }}</dt>
                    <dd class="font-mono font-semibold text-strong">{{ $session['code'] }}</dd>
                    <dt class="text-muted">{{ __('schedule.detail.time') }}</dt>
                    <dd class="tabular">{{ $session['start'] }}–{{ $session['end'] }}</dd>
                    <dt class="text-muted">{{ __('schedule.detail.court') }}</dt>
                    <dd>{{ $courtsById[$session['court_id']]['name'] }}</dd>
                    <dt class="text-muted">{{ __('schedule.detail.class') }}</dt>
                    <dd>{{ $session['class'] }}</dd>
                    <dt class="text-muted">{{ __('schedule.detail.coach') }}</dt>
                    <dd>{{ $session['coach'] ?? __('ui.session.no_coach') }}</dd>
                    <dt class="text-muted">{{ __('schedule.detail.participants') }}</dt>
                    <dd class="min-w-0 break-words">{{ $session['participant'] }} @if ($session['extra'] > 0)<span class="text-muted">{{ __('ui.session.more_participants', ['count' => $session['extra']]) }}</span>@endif</dd>
                    <dt class="text-muted">{{ __('schedule.detail.payment') }}</dt>
                    <dd><x-ui.status-badge :status="$session['payment']" /></dd>
                </dl>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-sm font-semibold text-strong">{{ __('schedule.detail.status') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (SessionStatus::cases() as $case)
                            <x-ui.chip type="radio" name="status-{{ $sid }}" value="{{ $case->value }}" :icon="$case->icon()" :checked="$case === $session['status']">{{ $case->label() }}</x-ui.chip>
                        @endforeach
                    </div>
                    <p class="flex gap-1.5 text-xs text-muted"><x-ui.icon name="info" class="size-4 shrink-0" />{{ __('schedule.detail.h1_note') }} {{ __('schedule.detail.reschedule_note') }}</p>
                </fieldset>

                <x-ui.switch id="ballboy-{{ $sid }}" :label="__('schedule.detail.ball_boy')" :checked="$session['ball_boy']" />
                <x-ui.field :label="__('schedule.detail.ball_boy_name')" for="ballboy-name-{{ $sid }}" :hint="__('schedule.detail.ball_boy_hint')">
                    <x-ui.select id="ballboy-name-{{ $sid }}" hint>
                        <option value="">{{ __('schedule.detail.not_set') }}</option>
                        @foreach ($ballBoys as $name) <option>{{ $name }}</option> @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.button variant="secondary" icon="message-circle" :data-toast="__('schedule.detail.saved_prototype')" data-toast-tone="info">{{ __('schedule.detail.reminder') }}</x-ui.button>
            </div>
            <x-slot:footer>
                <x-ui.button variant="secondary" data-dialog-close>{{ __('ui.actions.cancel') }}</x-ui.button>
                <x-ui.button icon="check" data-dialog-close :data-toast="__('schedule.detail.saved_prototype')" data-toast-tone="info">{{ __('schedule.detail.save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    @endforeach
</x-layouts.app>
