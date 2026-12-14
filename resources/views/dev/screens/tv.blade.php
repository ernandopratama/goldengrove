@php
    // Layar TV 16:9 (DESIGN_SYSTEM §4): tema gelap terkunci, huruf besar, tanpa interaksi.
    // Ukuran rem diskalakan dari viewport (.gg-tv di components.css) agar 1920×1080 dan 4K sama proporsinya.
    $locale = app()->getLocale();
    $toneText = ['success' => 'text-success', 'info' => 'text-info', 'neutral' => 'text-neutral', 'warning' => 'text-warning-text', 'danger' => 'text-danger'];
    $color = fn ($c) => \App\Support\Ui\CourtColor::safe($c);
@endphp

<x-layouts.base :title="__('tv.title')" theme="dark" class="gg-tv">
    <x-slot:head>
        {{-- D-044: muat ulang 60 detik. Versi Livewire memakai wire:poll.visible.60s. --}}
        <meta http-equiv="refresh" content="60">
    </x-slot:head>

    <div class="flex min-h-dvh flex-col gap-6 p-6 md:h-dvh md:overflow-hidden md:p-10">
        <header class="flex flex-wrap items-end justify-between gap-x-8 gap-y-2">
            <p class="font-display text-4xl font-extrabold uppercase leading-none tracking-wide text-strong">
                Golden Grove <span class="font-script text-5xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
            </p>
            <div class="text-right">
                <p class="text-2xl text-muted">{{ $now->locale($locale)->translatedFormat('l, j F Y') }}</p>
                <p class="tabular font-display text-7xl font-bold leading-none text-strong">
                    <time data-tv-clock @if ($frozen) data-frozen @endif aria-label="{{ __('tv.clock') }}">{{ $now->format('H.i') }}</time>
                </p>
            </div>
        </header>

        <main class="grid min-h-0 flex-1 gap-6 md:grid-cols-[minmax(0,1fr)_30rem]">
            <section aria-labelledby="tv-courts" class="flex min-h-0 flex-col gap-4">
                <h1 id="tv-courts" class="sr-only">{{ __('tv.courts') }}</h1>
                <div class="grid min-h-0 flex-1 gap-6 sm:grid-cols-2 sm:grid-rows-2">
                    @foreach ($live as $l)
                        @php $tone = $l['status']->tone(); @endphp
                        <article style="--court: {{ $color($l['court']['color']) }}"
                            class="relative flex min-h-0 min-w-0 flex-col justify-between gap-4 overflow-hidden rounded-xl border border-border bg-surface py-6 pl-10 pr-8">
                            <span class="gg-court-strip w-3!" aria-hidden="true"></span>
                            <header class="flex min-w-0 items-center justify-between gap-4">
                                <h2 class="truncate font-display text-4xl font-bold text-strong">{{ $l['court']['name'] }}</h2>
                                <p class="inline-flex shrink-0 items-center gap-2 text-2xl font-bold {{ $toneText[$tone] ?? 'text-neutral' }}">
                                    <x-ui.icon :name="$l['status']->icon()" class="size-8" />{{ $l['status']->label() }}
                                </p>
                            </header>
                            <dl class="flex min-w-0 flex-col gap-3">
                                <div class="min-w-0">
                                    <dt class="text-xl text-muted">{{ __('ui.court.now') }}</dt>
                                    <dd class="truncate text-3xl font-bold text-strong">
                                        @if ($l['now']) <span class="tabular">{{ $l['now']['time'] }}</span> · {{ $l['now']['name'] }} @else {{ __('ui.court.none') }} @endif
                                    </dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-xl text-muted">{{ __('ui.court.next') }}</dt>
                                    <dd class="truncate text-2xl text-text">
                                        @if ($l['next']) <span class="tabular">{{ $l['next']['time'] }}</span> · {{ $l['next']['name'] }} @else {{ __('ui.court.none') }} @endif
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Rotasi halaman tiap 15 detik tanpa animasi (DESIGN_SYSTEM §2.6: jam/status TV tidak dianimasikan) --}}
            <section aria-labelledby="tv-next" class="flex min-h-0 flex-col gap-4 overflow-hidden rounded-xl border border-border bg-surface p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                    <h2 id="tv-next" class="font-display text-2xl font-bold text-strong">{{ __('tv.upcoming') }}</h2>
                    @if (count($pages) > 1)
                        <p class="tabular whitespace-nowrap text-lg text-muted" data-tv-page-label data-template="{{ __('tv.page', ['current' => ':current', 'total' => ':total']) }}">
                            {{ __('tv.page', ['current' => 1, 'total' => count($pages)]) }}
                        </p>
                    @endif
                </div>
                @if ($live && $live[0]['status'] === \App\Domain\Display\Enums\CourtLiveStatus::Closed)
                    <p class="text-2xl text-muted">{{ __('tv.closed') }}</p>
                @elseif (! $pages)
                    <p class="text-2xl text-muted">{{ __('tv.upcoming_empty') }}</p>
                @endif
                @foreach ($pages as $i => $page)
                    <ul class="flex min-h-0 flex-col divide-y divide-border" data-tv-page @if ($i > 0) hidden @endif>
                        @foreach ($page as $row)
                            <li class="grid grid-cols-[5.5rem_minmax(0,1fr)] items-center gap-x-4 gap-y-1 py-3">
                                <span class="tabular row-span-2 text-3xl font-bold text-strong">{{ $row['time'] }}</span>
                                <span class="truncate text-2xl font-semibold text-text">{{ $row['name'] }}</span>
                                <span class="flex items-center gap-2 text-lg text-muted">
                                    <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $color($row['court']['color']) }}" aria-hidden="true"></span>{{ $row['court']['name'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </section>
        </main>

        <footer class="flex flex-wrap justify-between gap-x-8 gap-y-1 text-base text-muted">
            <p>{{ __('tv.prototype_note') }}</p>
            <p class="tabular">{{ __('tv.updated', ['time' => $now->format('H.i')]) }}</p>
        </footer>
    </div>
</x-layouts.base>
