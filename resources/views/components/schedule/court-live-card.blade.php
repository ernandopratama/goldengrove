{{--
    Kartu live court (FR-23): nama court, status (teks + ikon), sesi berjalan, sesi berikutnya.
    $now / $next: ['name' => ..., 'time' => ...] atau null. Status live tidak dianimasikan (D-046).
--}}
@props([
    'court',
    'courtColor' => '#5B6B60',
    'status',            // \App\Domain\Display\Enums\CourtLiveStatus
    'now' => null,
    'next' => null,
])
@php $color = \App\Support\Ui\CourtColor::safe($courtColor); @endphp
<article style="--court: {{ $color }}"
    {{ $attributes->merge(['class' => 'gg-session relative flex min-w-0 flex-col gap-3 overflow-hidden rounded-lg border border-border bg-surface py-4 pl-5 pr-4']) }}>
    <span class="gg-court-strip" aria-hidden="true"></span>
    <header class="flex min-w-0 items-center justify-between gap-2">
        <h3 class="truncate text-lg font-bold">{{ $court }}</h3>
        <x-ui.status-badge :status="$status" class="shrink-0" />
    </header>
    <dl class="grid gap-2 text-sm">
        <div class="min-w-0">
            <dt class="text-muted">{{ __('ui.court.now') }}</dt>
            <dd class="truncate font-semibold text-strong">
                @if ($now) <span class="tabular">{{ $now['time'] }}</span> · {{ $now['name'] }} @else {{ __('ui.court.none') }} @endif
            </dd>
        </div>
        <div class="min-w-0">
            <dt class="text-muted">{{ __('ui.court.next') }}</dt>
            <dd class="truncate text-text">
                @if ($next) <span class="tabular">{{ $next['time'] }}</span> · {{ $next['name'] }} @else {{ __('ui.court.none') }} @endif
            </dd>
        </div>
    </dl>
</article>
