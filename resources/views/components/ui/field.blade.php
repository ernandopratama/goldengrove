{{-- Label + kontrol + pesan. Error dikaitkan ke kontrol lewat id "<for>-error" (aria-describedby). --}}
@props([
    'label',
    'for',
    'hint' => null,
    'error' => null,
    'required' => false,
])
<div {{ $attributes->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $for }}" class="text-sm font-semibold text-strong">
        {{ $label }}
        @if ($required)
            <span class="font-normal text-muted">({{ __('ui.state.required') }})</span>
        @endif
    </label>
    {{ $slot }}
    @if ($error)
        <p id="{{ $for }}-error" class="flex items-start gap-1.5 text-sm text-danger">
            <x-ui.icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />
            <span>{{ $error }}</span>
        </p>
    @elseif ($hint)
        <p id="{{ $for }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
