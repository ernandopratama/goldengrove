@props(['item', 'active' => false])
@php
    $label = __('nav.'.$item['key']);
    $base = 'flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-semibold';
@endphp
@if ($item['href'])
    <a href="{{ $item['href'] }}" @if ($active) aria-current="page" @endif
        class="{{ $base }} {{ $active ? 'bg-surface-2 text-strong' : 'text-text hover:bg-surface-2' }}">
        <x-ui.icon :name="$item['icon']" class="size-5 {{ $active ? 'text-primary' : 'text-muted' }}" />
        <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
        @isset($item['count'])
            <span class="tabular rounded-sm bg-warning-bg px-1.5 text-xs text-warning-text" aria-hidden="true">{{ $item['count'] }}</span>
            <span class="sr-only">{{ __('nav.approvals_count', ['count' => $item['count']]) }}</span>
        @endisset
    </a>
@else
    {{-- Layar belum ada di prototipe: bukan tautan agar tidak menjadi tautan mati. --}}
    <span title="{{ __('nav.not_in_prototype') }}" class="{{ $base }} text-muted">
        <x-ui.icon :name="$item['icon']" class="size-5" />
        <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
        @isset($item['count'])
            <span class="tabular rounded-sm bg-warning-bg px-1.5 text-xs text-warning-text" aria-hidden="true">{{ $item['count'] }}</span>
            <span class="sr-only">{{ __('nav.approvals_count', ['count' => $item['count']]) }}</span>
        @endisset
    </span>
@endif
