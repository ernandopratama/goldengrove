{{-- Item bottom nav HP. Target sentuh 64 px tinggi; label teks selalu tampil (bukan ikon saja). --}}
@props(['item', 'active' => false])
@php
    $label = __('nav.'.$item['key']);
    $primary = $item['primary'] ?? false;
    $classes = 'gg-press relative flex min-h-16 w-full flex-col items-center justify-center gap-0.5 text-xs font-semibold';
@endphp
@if ($item['href'])
    <a href="{{ $item['href'] }}" @if ($active) aria-current="page" @endif
        class="{{ $classes }} {{ $active ? 'text-primary' : ($primary ? 'text-strong' : 'text-muted') }}">
@else
    <span title="{{ __('nav.not_in_prototype') }}" class="{{ $classes }} text-muted opacity-70">
@endif
        @if ($primary)
            <span class="flex size-9 items-center justify-center rounded-full bg-primary text-on-primary">
                <x-ui.icon :name="$item['icon']" class="size-5" />
            </span>
        @else
            <x-ui.icon :name="$item['icon']" />
        @endif
        <span class="max-w-full truncate px-1">{{ $label }}</span>
        @isset($item['count'])
            <span class="tabular absolute right-[calc(50%-1.5rem)] top-2 rounded-sm bg-warning-bg px-1 text-[0.6875rem] leading-4 text-warning-text"
                aria-hidden="true">{{ $item['count'] }}</span>
            <span class="sr-only">{{ __('nav.approvals_count', ['count' => $item['count']]) }}</span>
        @endisset
@if ($item['href'])
    </a>
@else
    </span>
@endif
