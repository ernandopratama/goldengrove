@props([
    'variant' => 'primary', // primary | secondary | ghost | danger
    'size' => 'md',         // md (44 px) | lg (52 px)
    'href' => null,
    'icon' => null,
    'iconRight' => null,
    'loading' => false,
    'disabled' => false,
    'type' => 'button',
])
@php
    $variants = [
        'primary' => 'bg-primary text-on-primary hover:brightness-110',
        'secondary' => 'bg-surface text-strong border border-border hover:bg-surface-2',
        'ghost' => 'bg-transparent text-strong hover:bg-surface-2',
        'danger' => 'bg-surface text-danger border border-danger hover:bg-surface-2',
    ];
    $sizes = ['md' => 'min-h-11 px-4 text-sm', 'lg' => 'min-h-13 px-5 text-base'];
    $inactive = $loading || $disabled;
    $classes = 'gg-press inline-flex items-center justify-center gap-2 rounded-md font-semibold select-none whitespace-nowrap cursor-pointer '
        .'disabled:cursor-not-allowed disabled:opacity-55 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href && ! $inactive)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) <x-ui.icon :name="$icon" /> @endif
        <span>{{ $slot }}</span>
        @if ($iconRight) <x-ui.icon :name="$iconRight" /> @endif
    </a>
@else
    <button type="{{ $type }}" @disabled($inactive) @if ($loading) aria-busy="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)
            <x-ui.icon name="loader-circle" class="gg-spin size-5 shrink-0" />
        @elseif ($icon)
            <x-ui.icon :name="$icon" />
        @endif
        <span>{{ $slot }}</span>
        @if ($iconRight && ! $loading) <x-ui.icon :name="$iconRight" /> @endif
    </button>
@endif
