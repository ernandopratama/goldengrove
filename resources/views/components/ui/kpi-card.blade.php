{{--
    Kartu KPI (DESIGN_SYSTEM §3): label kecil, angka besar tabular, petunjuk opsional, perubahan vs periode lalu.
    $delta dalam persen (int|null). Arah ditulis sebagai teks + ikon, bukan warna saja; naik tidak selalu baik.
--}}
@props(['label', 'value', 'hint' => null, 'delta' => null])
@php
    $direction = $delta === null ? null : ($delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat'));
    $icon = ['up' => 'trending-up', 'down' => 'trending-down', 'flat' => 'minus'][$direction] ?? null;
@endphp
<div {{ $attributes->merge(['class' => '@container flex min-w-0 flex-col gap-1 rounded-lg border border-border bg-surface p-4']) }}>
    <p class="line-clamp-2 text-sm text-muted">{{ $label }}</p>
    {{-- Angka tidak pernah dipotong: ukuran menyesuaikan lebar kartu (container query). --}}
    <p class="tabular font-display text-[clamp(1.25rem,16cqi,1.875rem)] leading-tight font-bold text-strong">{{ $value }}</p>
    @if ($direction)
        <p class="flex items-start gap-1.5 text-sm text-muted">
            <x-ui.icon :name="$icon" class="mt-0.5 size-4" />
            <span><span class="tabular font-semibold text-text">{{ __('ui.kpi.'.$direction) }} {{ abs($delta) }}%</span> {{ __('ui.kpi.vs_previous') }}</span>
        </p>
    @elseif ($hint)
        <p class="text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
