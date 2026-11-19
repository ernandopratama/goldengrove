{{-- Saklar on/off (mis. pakai ball boy). Checkbox asli dengan role switch: keyboard dan form bawaan. --}}
@props(['id', 'label', 'hint' => null])
<label for="{{ $id }}" class="flex min-h-11 cursor-pointer items-center justify-between gap-4">
    <span class="flex min-w-0 flex-col">
        <span class="text-sm font-semibold text-strong">{{ $label }}</span>
        @if ($hint) <span class="text-sm text-muted">{{ $hint }}</span> @endif
    </span>
    <input id="{{ $id }}" type="checkbox" role="switch" {{ $attributes->merge(['class' => 'gg-switch']) }}>
</label>
