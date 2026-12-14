@php
    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $code = $booking['code'];
    $color = fn ($c) => \App\Support\Ui\CourtColor::safe($c);
    $url = fn (array $q) => route('dev.screens.portal.reschedule', array_merge($keep, ['code' => $code, 'date' => $date->toDateString(), 'court' => $courtId], $q));
    $court = collect($courts)->firstWhere('id', $courtId);
    $durationLabel = rtrim(rtrim(number_format($duration / 60, 1, $locale === 'id' ? ',' : '.', ''), '0'), ',.');
    $back = route('dev.screens.portal', $keep);
@endphp

<x-layouts.portal :title="__('portal.reschedule.title')" active="bookings" :theme="$theme">
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <a href="{{ $back }}" class="inline-flex min-h-11 items-center gap-1 self-start text-sm font-semibold text-link">
                <x-ui.icon name="chevron-left" class="size-4" />{{ __('portal.ticket.back') }}
            </a>
            <h1 class="text-xl font-bold">{{ __('portal.reschedule.title') }}</h1>
        </div>

        {{-- Jadwal sekarang --}}
        <section aria-labelledby="rs-current" class="flex flex-col gap-1 rounded-lg border border-border bg-surface p-4">
            <h2 id="rs-current" class="text-sm font-semibold text-muted">{{ __('portal.reschedule.current') }}</h2>
            <p class="tabular text-lg font-bold text-strong">{{ $booking['date']->locale($locale)->translatedFormat('l, j F Y') }}</p>
            <p class="tabular text-text">{{ $booking['start'] }}–{{ $booking['end'] }} · {{ $booking['court'] }} · <span class="font-mono text-sm">{{ $code }}</span></p>
        </section>

        @if (! $booking['can_change'])
            {{-- Setelah batas 23.59 hari H-1, pelanggan tidak dapat mengubah sendiri (D-050); admin dapat dengan alasan tercatat (D-051). --}}
            <div class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                <p class="flex items-start gap-2 text-sm text-text"><x-ui.icon name="lock" class="mt-0.5 size-5 shrink-0 text-muted" />{{ __('portal.my.deadline_passed') }}</p>
                <p class="text-sm text-muted">{{ __('portal.reschedule.locked_body') }}</p>
                <x-ui.button :href="$back" variant="secondary" class="self-start">{{ __('portal.ticket.back') }}</x-ui.button>
            </div>
        @else
            <p class="text-sm text-text">{{ __('portal.my.approved_note', ['date' => $booking['deadline']->locale($locale)->translatedFormat('l, j F')]) }}</p>

            <section aria-labelledby="rs-days" class="flex flex-col gap-2">
                <h2 id="rs-days" class="text-sm font-semibold text-strong">{{ __('portal.slots.days') }}</h2>
                <ul class="-mx-4 flex snap-x gap-2 overflow-x-auto overscroll-x-contain px-4 pb-1 md:mx-0 md:px-0">
                    @foreach ($days as $day)
                        @php $on = $day->isSameDay($date); @endphp
                        <li class="snap-start">
                            <a href="{{ $url(['date' => $day->toDateString()]) }}" @if ($on) aria-current="date" @endif
                                aria-label="{{ $day->locale($locale)->translatedFormat('l, j F') }}"
                                class="gg-press flex min-h-16 w-14 flex-col items-center justify-center rounded-md border text-sm {{ $on ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-strong' }}">
                                <span class="text-xs {{ $on ? '' : 'text-muted' }}">{{ $day->locale($locale)->translatedFormat('D') }}</span>
                                <span class="tabular text-lg font-bold leading-6">{{ $day->day }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="rs-courts" class="flex flex-col gap-2">
                <h2 id="rs-courts" class="text-sm font-semibold text-strong">{{ __('portal.slots.courts') }}</h2>
                <div class="grid grid-cols-2 gap-2 min-[400px]:grid-cols-4">
                    @foreach ($courts as $c)
                        @php $on = $c['id'] === $courtId; @endphp
                        <a href="{{ $url(['court' => $c['id']]) }}" @if ($on) aria-current="true" @endif
                            class="gg-press flex min-h-11 items-center justify-center gap-2 rounded-md border px-2 text-sm font-semibold {{ $on ? 'border-primary bg-surface text-strong shadow-[inset_0_0_0_1px_var(--gg-primary)]' : 'border-border bg-surface text-text' }}">
                            <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $color($c['color']) }}" aria-hidden="true"></span>{{ $c['name'] }}
                        </a>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="rs-free" class="flex flex-col gap-2">
                <div>
                    <h2 id="rs-free" class="text-lg font-bold">{{ __('portal.reschedule.free_title') }}</h2>
                    <p class="text-sm text-muted">{{ __('portal.reschedule.free_hint', ['duration' => $durationLabel]) }}</p>
                </div>
                @if ($free)
                    <ul class="grid grid-cols-4 gap-2 md:grid-cols-6">
                        @foreach ($free as $time)
                            @php $picked = $start === $time; @endphp
                            <li>
                                <a href="{{ $url(['start' => $time]) }}" @if ($picked) aria-current="true" @endif
                                    aria-label="{{ __('portal.slots.pick', ['time' => $time, 'court' => $court['name']]) }}"
                                    class="gg-press tabular flex min-h-11 items-center justify-center rounded-md border font-semibold {{ $picked ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-strong hover:border-primary' }}">{{ $time }}</a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="rounded-lg border border-border bg-surface">
                        <x-ui.empty-state icon="calendar">{{ __('portal.reschedule.empty') }}</x-ui.empty-state>
                    </div>
                @endif
                <p class="flex items-start gap-1.5 text-xs text-muted"><x-ui.icon name="lock" class="mt-px size-3.5" />{{ __('portal.slots.privacy') }}</p>
            </section>

            {{-- Ringkasan perubahan: sebelum dan sesudah (D-052). Konfirmasi aktif setelah jam baru dipilih. --}}
            <section aria-labelledby="rs-summary" class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                <h2 id="rs-summary" class="text-sm font-semibold text-muted">{{ __('portal.reschedule.summary') }}</h2>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                    <dt class="text-muted">{{ __('portal.reschedule.before') }}</dt>
                    <dd class="tabular">{{ $booking['date']->locale($locale)->translatedFormat('D, j M') }} · {{ $booking['start'] }}–{{ $booking['end'] }} · {{ $booking['court'] }}</dd>
                    <dt class="text-muted">{{ __('portal.reschedule.after') }}</dt>
                    <dd class="tabular font-semibold text-strong">
                        @if ($start) {{ $date->locale($locale)->translatedFormat('D, j M') }} · {{ $start }}–{{ $endOf($start) }} · {{ $court['name'] }}
                        @else <span class="font-normal text-muted">{{ __('portal.reschedule.pick_first') }}</span> @endif
                    </dd>
                </dl>
                <x-ui.prototype-note>{{ __('portal.reschedule.effect') }}</x-ui.prototype-note>
                <x-ui.prototype-note>{{ __('portal.reschedule.pending_note') }}</x-ui.prototype-note>
            </section>

            <div class="sticky bottom-0 -mx-4 flex flex-col gap-2 border-t border-border bg-bg/95 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 backdrop-blur">
                <x-ui.button size="lg" icon="refresh-cw" class="w-full" :disabled="! $start" :data-toast="__('portal.reschedule.submitted_prototype')" data-toast-tone="info">{{ __('portal.reschedule.confirm') }}</x-ui.button>
                @unless ($start) <p class="text-sm text-muted">{{ __('portal.reschedule.pick_first') }}</p> @endunless
            </div>
        @endif
    </div>
</x-layouts.portal>
