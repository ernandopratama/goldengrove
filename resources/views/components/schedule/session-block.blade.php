{{--
    Blok sesi di grid jadwal (DESIGN_SYSTEM §3). Warna court berasal dari master data (FR-07),
    jadi divalidasi sebagai hex sebelum masuk atribut style. Jenis sesi ditandai ikon + teks tersembunyi,
    status Dibatalkan tampil redup + label (FR-26). Tinggi blok diatur oleh grid pemakai.
--}}
@props([
    'participant',
    'extra' => 0,
    'classLabel',
    'coach' => null,
    'end',
    'type' => 'coaching', // rental | coaching | academy
    'courtColor' => '#5B6B60',
    'status' => null,      // \App\Domain\Booking\Enums\SessionStatus|null
    'compact' => false,    // blok pendek di grid: baris coach disembunyikan agar jam selesai tetap terlihat
])
@php
    $color = \App\Support\Ui\CourtColor::safe($courtColor);
    $typeIcon = ['rental' => 'land-plot', 'coaching' => 'user-round-check', 'academy' => 'graduation-cap'][$type] ?? 'user-round-check';
    $cancelled = $status === \App\Domain\Booking\Enums\SessionStatus::Cancelled;
@endphp
<div style="--court: {{ $color }}"
    {{ $attributes->merge(['class' => 'gg-session relative flex h-full min-w-0 flex-col gap-0.5 overflow-hidden rounded-md border border-border bg-surface py-2 pl-3.5 pr-2 text-left text-sm '.($cancelled ? 'opacity-60' : '')]) }}>
    <span class="gg-court-strip" aria-hidden="true"></span>
    <p class="flex min-w-0 shrink-0 items-center gap-1.5 font-semibold text-strong">
        <x-ui.icon :name="$typeIcon" class="size-4 shrink-0 text-muted" />
        <span class="sr-only">{{ __('ui.session_type.'.$type) }}:</span>
        <span class="truncate {{ $cancelled ? 'line-through' : '' }}" title="{{ $participant }}">{{ $participant }}</span>
        @if ($extra > 0)
            <span class="tabular shrink-0 text-muted">{{ __('ui.session.more_participants', ['count' => $extra]) }}</span>
        @endif
    </p>
    <p class="shrink-0 truncate text-muted" title="{{ $classLabel }}">{{ $classLabel }}</p>
    @php $coachText = $coach ? __('ui.session.coach', ['name' => $coach]) : __('ui.session.no_coach'); @endphp
    @unless ($compact)
        <p class="shrink-0 truncate text-muted" title="{{ $coachText }}">{{ $coachText }}</p>
    @endunless
    <p class="tabular shrink-0 text-muted">{{ __('ui.session.until', ['time' => $end]) }}</p>
    @if ($status && $status !== \App\Domain\Booking\Enums\SessionStatus::Scheduled)
        <x-ui.status-badge :status="$status" class="mt-1 self-start" />
    @endif
</div>
