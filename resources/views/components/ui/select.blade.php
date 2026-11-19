@props(['id', 'error' => false, 'hint' => false])
<div class="relative">
    <select id="{{ $id }}"
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->merge(['class' => 'gg-control appearance-none pr-10']) }}>
        {{ $slot }}
    </select>
    <x-ui.icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 size-5 -translate-y-1/2 text-muted" />
</div>
