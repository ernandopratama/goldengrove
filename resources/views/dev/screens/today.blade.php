@php
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();

    // Grafik batang satu seri (skill dataviz): satu hue, batang tipis, ujung atas membulat 4 px menempel ke baseline,
    // grid samar, tanpa legenda (judul menamai seri), tooltip per batang, tabel alternatif.
    // Dibuat dengan HTML/CSS, bukan SVG viewBox, agar ukuran teks tetap nyata di layar HP.
    $max = max(4, (int) ceil(max($hours) / 2) * 2);
@endphp

<x-layouts.app :title="__('today.title')" active="today" :theme="$theme">
    <div class="flex flex-col gap-6 px-4 py-4">
        <p class="text-muted">{{ $now->locale($locale)->translatedFormat('l, j F Y · H.i') }}</p>

        {{-- KPI hari ini (FRONTEND_ARCHITECTURE §3 Beranda) --}}
        <section aria-label="{{ __('today.title') }}" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <x-ui.kpi-card :label="__('today.kpi.sessions')" :value="$stats['sessions']" :hint="__('today.kpi.sessions_hint', ['done' => $stats['done'], 'cancelled' => $stats['cancelled']])" />
            <x-ui.kpi-card :label="__('today.kpi.free_now')" :value="__('today.kpi.free_now_value', ['free' => $stats['free'], 'total' => $stats['courts']])" />
            <x-ui.kpi-card :label="__('today.kpi.remaining')" :value="$stats['remaining']" :hint="__('today.kpi.remaining_hint')" />
            <x-ui.kpi-card :label="__('today.kpi.approvals')" :value="$stats['approvals']" />
            <x-ui.kpi-card :label="__('today.kpi.unpaid')" :value="$stats['unpaid']" :hint="__('today.kpi.unpaid_hint')" />
            <x-ui.kpi-card :label="__('today.kpi.reminders')" :value="$stats['reminders']" :hint="__('today.kpi.reminders_hint')" />
        </section>

        {{-- Court sekarang (FR-23). Tidak dianimasikan dan tanpa indikator berdenyut (D-046). --}}
        <section aria-labelledby="t-live" class="flex flex-col gap-3">
            <h2 id="t-live" class="text-lg font-bold">{{ __('today.live') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($live as $l)
                    <x-schedule.court-live-card :court="$l['court']['name']" :court-color="$l['court']['color']" :status="$l['status']" :now="$l['now']" :next="$l['next']" />
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:items-start">
            <section aria-labelledby="t-chart" class="flex min-w-0 flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                <h2 id="t-chart" class="text-lg font-bold">{{ __('today.chart_title') }}</h2>
                <p id="t-chart-desc" class="sr-only">{{ __('today.chart_desc') }}</p>
                <div class="grid grid-cols-[1.75rem_minmax(0,1fr)] gap-x-2" role="img" aria-labelledby="t-chart t-chart-desc">
                    {{-- Sumbu Y: 0, setengah, maksimum --}}
                    <div class="tabular relative h-44 text-right text-xs text-muted" aria-hidden="true">
                        @foreach ([$max, $max / 2, 0] as $tick)
                            <span class="absolute right-0 -translate-y-1/2" style="top: {{ (1 - $tick / $max) * 100 }}%">{{ $tick }}</span>
                        @endforeach
                    </div>
                    <div class="relative h-44 border-b border-muted" aria-hidden="true">
                        <span class="absolute inset-x-0 top-0 border-t border-border"></span>
                        <span class="absolute inset-x-0 top-1/2 border-t border-border"></span>
                        <div class="absolute inset-0 grid items-end" style="grid-template-columns: repeat({{ count($hours) }}, minmax(0, 1fr))">
                            @foreach ($hours as $hour => $count)
                                @php $isNow = $nowHour === $hour; @endphp
                                {{-- Kolom penuh = area sentuh/hover lebih besar dari batang; title = tooltip per batang --}}
                                <div class="relative flex h-full flex-col items-center justify-end" title="{{ __('today.chart_tooltip', ['hour' => sprintf('%02d.00', $hour), 'count' => $count]) }}">
                                    @if ($isNow)
                                        <span class="tabular mb-1 whitespace-nowrap text-xs font-bold text-strong">{{ $count }}</span>
                                    @endif
                                    @if ($count > 0)
                                        <span class="block w-[min(1.25rem,70%)] rounded-t-[4px] bg-primary" style="height: {{ $count / $max * 100 }}%"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    {{-- Sumbu X: label tiap 2 jam dan jam sekarang --}}
                    <span></span>
                    <div class="tabular mt-1 grid text-center text-xs text-muted" style="grid-template-columns: repeat({{ count($hours) }}, minmax(0, 1fr))" aria-hidden="true">
                        @foreach ($hours as $hour => $count)
                            @php $isNow = $nowHour === $hour; @endphp
                            <span class="{{ $isNow ? 'font-bold text-strong' : '' }}">{{ $loop->index % 2 === 0 || $isNow ? sprintf('%02d', $hour) : '' }}</span>
                        @endforeach
                    </div>
                </div>
                @if ($nowHour !== null)
                    <p class="text-xs text-muted">{{ __('today.chart_tooltip', ['hour' => sprintf('%02d.00', $nowHour), 'count' => $hours[$nowHour] ?? 0]) }} ({{ __('today.now') }})</p>
                @endif
                <details class="text-sm">
                    <summary class="min-h-11 cursor-pointer content-center font-semibold text-link">{{ __('today.chart_table') }}</summary>
                    <x-ui.table :caption="__('today.chart_title')" class="mt-2">
                        <x-slot:head><tr><th scope="col">{{ __('today.col_hour') }}</th><th scope="col" class="gg-num">{{ __('today.col_sessions') }}</th></tr></x-slot:head>
                        @foreach ($hours as $hour => $count)
                            <tr><td class="tabular">{{ sprintf('%02d.00', $hour) }}</td><td class="gg-num">{{ $count }}</td></tr>
                        @endforeach
                    </x-ui.table>
                </details>
            </section>

            <div class="flex min-w-0 flex-col gap-6">
                <section aria-labelledby="t-next" class="flex flex-col gap-2">
                    <h2 id="t-next" class="text-lg font-bold">{{ __('today.next') }}</h2>
                    @forelse ($next as $s)
                        <div class="flex items-center gap-3 rounded-md border border-border bg-surface px-3 py-2 text-sm">
                            <span class="tabular w-11 shrink-0 font-semibold text-strong">{{ $s['start'] }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $s['participant'] }} <span class="text-muted">· {{ $courtNames[$s['court_id']] }}</span></span>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('today.next_empty') }}</p>
                    @endforelse
                </section>

                <section aria-labelledby="t-unpaid" class="flex flex-col gap-2">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 id="t-unpaid" class="text-lg font-bold">{{ __('today.unpaid_list') }}</h2>
                        <a href="{{ route('dev.screens.bookings', $keep + ['payment' => 'outstanding']) }}" class="text-sm font-semibold text-link">{{ __('today.see_all') }}</a>
                    </div>
                    @foreach ($unpaid as $b)
                        <a href="{{ route('dev.screens.bookings.show', array_merge(['code' => $b['code']], $keep)) }}" class="gg-press flex items-center gap-3 rounded-md border border-border bg-surface px-3 py-2 text-sm">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-strong">{{ $b['participant'] }}</span>
                                <span class="tabular block text-muted">{{ $b['date']->locale($locale)->translatedFormat('D, j M') }} · {{ $b['start'] }}</span>
                            </span>
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                <span class="tabular font-semibold text-strong">{{ Money::format($b['total'] - $b['paid']) }}</span>
                                <x-ui.status-badge :status="$b['payment']" />
                            </span>
                        </a>
                    @endforeach
                </section>

                <section aria-labelledby="t-rem" class="flex flex-col gap-2">
                    <h2 id="t-rem" class="text-lg font-bold">{{ __('today.reminders_list') }}</h2>
                    <p class="text-xs text-muted">{{ __('today.reminders_note') }}</p>
                    @foreach ($reminders as $s)
                        <div class="flex items-center gap-3 rounded-md border border-border bg-surface py-1.5 pl-3 pr-1.5 text-sm">
                            <span class="tabular w-11 shrink-0 font-semibold text-strong">{{ $s['start'] }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $s['participant'] }}</span>
                            <x-ui.button variant="secondary" icon="message-circle" :aria-label="__('today.send_label', ['name' => $s['participant']])"
                                :data-toast="__('today.sent_prototype')" data-toast-tone="info">{{ __('today.send') }}</x-ui.button>
                        </div>
                    @endforeach
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
