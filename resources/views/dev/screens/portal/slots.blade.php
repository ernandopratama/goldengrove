@php
    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $url = fn (array $q) => route('dev.screens.portal.slots', array_merge($keep, ['date' => $date->toDateString(), 'court' => $courtId], $q));
    $court = collect($courts)->firstWhere('id', $courtId);
    $times = $free[$courtId] ?? [];
    $color = fn ($c) => \App\Support\Ui\CourtColor::safe($c);
@endphp

<x-layouts.portal :title="__('portal.slots.title')" active="slots" :theme="$theme">
    <div class="flex flex-col gap-5">
        <h1 class="text-xl font-bold">{{ __('portal.slots.title') }}</h1>

        {{-- Navigator tanggal mingguan (FRONTEND_ARCHITECTURE §3a). Gulir horizontal native, tanpa animasi. --}}
        <section aria-labelledby="ps-days" class="flex flex-col gap-2">
            <h2 id="ps-days" class="text-sm font-semibold text-strong">{{ __('portal.slots.days') }}</h2>
            <ul class="-mx-4 flex snap-x scroll-px-4 gap-2 overflow-x-auto overscroll-x-contain px-4 pb-1 md:mx-0 md:scroll-px-0 md:px-0">
                @foreach ($days as $day)
                    @php
                        $on = $day->isSameDay($date);
                        $n = $perDay[$day->toDateString()] ?? 0;
                    @endphp
                    <li class="snap-start">
                        <a href="{{ $url(['date' => $day->toDateString()]) }}" @if ($on) aria-current="date" @endif
                            aria-label="{{ $day->locale($locale)->translatedFormat('l, j F') }}, {{ $n > 0 ? __('portal.slots.free_count', ['count' => $n]) : __('portal.slots.day_full') }}"
                            class="gg-press flex min-h-20 w-16 flex-col items-center justify-center rounded-md border text-sm {{ $on ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-strong' }}">
                            <span class="text-xs {{ $on ? '' : 'text-muted' }}">{{ $day->locale($locale)->translatedFormat('D') }}</span>
                            <span class="tabular text-lg font-bold leading-6">{{ $day->day }}</span>
                            {{-- Ketersediaan ditulis sebagai teks, bukan hanya warna --}}
                            <span class="tabular whitespace-nowrap text-[0.6875rem] leading-4 {{ $on ? '' : 'text-muted' }}" aria-hidden="true">{{ $n > 0 ? __('portal.slots.day_free', ['count' => $n]) : __('portal.slots.day_full') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="ps-courts" class="flex flex-col gap-2">
            <h2 id="ps-courts" class="text-sm font-semibold text-strong">{{ __('portal.slots.courts') }}</h2>
            <div class="grid grid-cols-2 gap-2 min-[400px]:grid-cols-4">
                @foreach ($courts as $c)
                    @php
                        $on = $c['id'] === $courtId;
                        $cn = count($free[$c['id']] ?? []);
                    @endphp
                    <a href="{{ $url(['court' => $c['id']]) }}" @if ($on) aria-current="true" @endif
                        aria-label="{{ $c['name'] }}, {{ $cn > 0 ? __('portal.slots.free_count', ['count' => $cn]) : __('portal.slots.day_full') }}"
                        class="gg-press flex min-h-11 items-center justify-center gap-2 rounded-md border px-2 text-sm font-semibold {{ $on ? 'border-primary bg-surface text-strong shadow-[inset_0_0_0_1px_var(--gg-primary)]' : 'border-border bg-surface text-text' }}">
                        <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $color($c['color']) }}" aria-hidden="true"></span>{{ $c['name'] }}
                        <span class="tabular text-xs font-normal text-muted" aria-hidden="true">{{ $cn > 0 ? $cn : __('portal.slots.day_full') }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ps-free" class="flex flex-col gap-2">
            <div>
                <h2 id="ps-free" class="text-lg font-bold">{{ __('portal.slots.free_title') }}</h2>
                <p class="text-sm text-muted">{{ $date->locale($locale)->translatedFormat('l, j F') }} · {{ $court['name'] }} · {{ __('portal.slots.free_hint') }}</p>
            </div>
            @if ($times)
                <ul class="grid grid-cols-4 gap-2 md:grid-cols-6">
                    @foreach ($times as $time)
                        <li>
                            <a href="{{ route('dev.screens.portal.book', array_merge($keep, ['date' => $date->toDateString(), 'court' => $courtId, 'start' => $time])) }}"
                                aria-label="{{ __('portal.slots.pick', ['time' => $time, 'court' => $court['name']]) }}"
                                class="gg-press tabular flex min-h-11 items-center justify-center rounded-md border border-border bg-surface font-semibold text-strong hover:border-primary">{{ $time }}</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="rounded-lg border border-border bg-surface">
                    <x-ui.empty-state icon="calendar">
                        {{ __('portal.slots.empty') }}
                        @if ($nearest)
                            <x-slot:action>
                                <x-ui.button variant="secondary" icon="calendar-days" class="mt-2"
                                    :href="$url(['date' => $nearest['date']->toDateString(), 'court' => $nearest['court']['id']])">{{ __('portal.slots.nearest', ['when' => $nearest['date']->locale($locale)->translatedFormat('D, j M').' · '.$nearest['court']['name'].' · '.$nearest['time']]) }}</x-ui.button>
                            </x-slot:action>
                        @endif
                    </x-ui.empty-state>
                </div>
            @endif
            <p class="flex items-start gap-1.5 text-xs text-muted"><x-ui.icon name="lock" class="mt-px size-3.5" />{{ __('portal.slots.privacy') }}</p>
        </section>
    </div>
</x-layouts.portal>
