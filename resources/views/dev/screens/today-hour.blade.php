@php
    use App\Domain\Booking\Enums\SessionStatus;

    /*
     * Potongan HTML isi modal "Detail jam" (kartu "Sesi berjalan per jam", bukan halaman penuh; diambil lewat fetch).
     * Memakai modal dan susunan yang sama dengan Detail hari (court-day): kartu ringkasan, lalu daftar sesi.
     * Hanya data turunan dari sesi hari ini: okupansi = menit court fisik terpakai di jam ini / (jumlah court fisik × 60).
     */
    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $label = fn (int $h) => sprintf('%02d.00', $h);
    $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    $scheduleUrl = route('dev.screens.schedule', $keep + ['date' => $date->toDateString()]);
@endphp

<div data-court-day class="@container flex flex-col gap-4">
    <section aria-labelledby="hour-title" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 @3xl:p-5">
        <header class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                @if ($isNow)<x-ui.badge tone="success">{{ ucfirst(__('today.now')) }}</x-ui.badge>@endif
                @if ($isPeak)<x-ui.badge tone="accent">{{ __('today.hour_peak') }}</x-ui.badge>@endif
                <span class="text-sm text-muted">{{ $date->locale($locale)->translatedFormat('l, j F Y') }}</span>
            </div>
            <h3 id="hour-title" class="tabular font-display text-2xl leading-tight font-medium text-strong @3xl:text-3xl">{{ $label($hour) }}–{{ $label($hour + 1) }}</h3>
        </header>

        <dl class="grid grid-cols-2 gap-2 @3xl:grid-cols-4 @3xl:gap-3">
            <div class="rounded-lg bg-surface-2 p-3">
                <dt class="text-xs text-muted">{{ __('today.col_sessions') }}</dt>
                <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ count($sessions) }}</dd>
            </div>
            <div class="rounded-lg bg-surface-2 p-3">
                <dt class="text-xs text-muted">{{ __('today.hour_courts') }}</dt>
                <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ $courtsUsed }}<span class="text-sm font-medium text-muted">/{{ $courtsTotal }}</span></dd>
            </div>
            <div class="rounded-lg bg-surface-2 p-3">
                <dt class="text-xs text-muted">{{ __('today.hour_people') }}</dt>
                <dd class="tabular mt-1 font-display text-2xl font-bold text-strong">{{ $people }}</dd>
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
                </dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="hour-sessions" class="flex min-w-0 flex-col gap-3">
        <h3 id="hour-sessions" class="flex items-center gap-2 font-display text-lg font-medium text-strong">
            {{ __('today.day_sessions') }}
            <span class="tabular inline-flex min-w-6 items-center justify-center rounded-full bg-surface-2 px-2 text-sm font-semibold text-text">{{ count($sessions) }}</span>
        </h3>
        <ol class="flex flex-col gap-2">
            @forelse ($sessions as $s)
                <li class="@container flex items-center gap-3 rounded-xl border border-border bg-surface p-3 @md:gap-4 @md:p-4">
                    <span aria-hidden="true" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-sm font-bold {{ $s['status'] === SessionStatus::Completed ? 'bg-gold text-on-gold' : 'bg-surface-2 text-strong' }}">{{ $initials($s['participant']) }}</span>
                    <div class="flex min-w-0 flex-1 flex-col gap-1 text-sm">
                        <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="font-semibold text-strong">{{ $s['participant'] }}@if ($s['extra']) <span class="tabular font-normal text-muted">+{{ $s['extra'] }}</span>@endif</span>
                            <x-ui.badge tone="accent">{{ $s['class'] }}</x-ui.badge>
                        </p>
                        <p class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-muted">
                            <span class="tabular font-semibold text-text">{{ $s['start'] }}–{{ $s['end'] }}</span>
                            <span class="inline-flex items-center gap-1"><x-ui.icon name="land-plot" class="size-3.5 shrink-0" />{{ $courtNames[$s['court_id']] ?? '' }}</span>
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
                </li>
            @empty
                <li class="rounded-lg border border-dashed border-border p-4 text-sm text-muted">{{ __('today.hour_empty') }}</li>
            @endforelse
        </ol>
    </section>

    <div class="sticky -bottom-4 z-10 -mx-5 -mb-4 flex flex-wrap items-center justify-end gap-3 border-t border-border bg-surface px-5 py-3">
        <x-ui.button variant="ghost" data-dialog-close>{{ __('today.day_close') }}</x-ui.button>
        <x-ui.button :href="$scheduleUrl" icon="calendar-days">{{ __('today.day_open_schedule') }}</x-ui.button>
    </div>
</div>
