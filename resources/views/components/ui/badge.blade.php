@props([
    'tone' => 'neutral', // success | warning | danger | info | neutral | gold | accent
    'icon' => null,
])
@php
    // Pasangan teks/latar di sini sudah diuji kontras (DesignTokenContrastTest).
    $tones = [
        'success' => 'text-success border-current/35 bg-surface',
        'danger' => 'text-danger border-current/35 bg-surface',
        'info' => 'text-info border-current/35 bg-surface',
        'neutral' => 'text-neutral border-current/35 bg-surface',
        'warning' => 'text-warning-text border-transparent bg-warning-bg',
        'gold' => 'text-on-gold border-transparent bg-gold',
        'accent' => 'text-text border-transparent bg-accent-soft',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex max-w-full items-center gap-1 rounded-sm border px-2 py-0.5 text-xs font-semibold leading-5 '.($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($icon) <x-ui.icon :name="$icon" class="size-3.5 shrink-0" /> @endif
    <span class="truncate">{{ $slot }}</span>
</span>
