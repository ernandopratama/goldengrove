{{-- Keadaan kosong dengan arahan (ui-ux-pro-max: empty-states). Slot = penjelasan, $action = tombol. --}}
@props(['icon' => 'inbox', 'title' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-2 px-4 py-10 text-center']) }}>
    <x-ui.icon :name="$icon" class="size-8 text-muted" />
    <p class="font-semibold text-strong">{{ $title ?? __('ui.empty.title') }}</p>
    <p class="max-w-sm text-sm text-muted">{{ $slot->isEmpty() ? __('ui.empty.body') : $slot }}</p>
    {{ $action ?? '' }}
</div>
