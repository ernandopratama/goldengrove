{{-- Ganti tema terang/gelap; pilihan disimpan di localStorage (preferensi, bukan data bisnis). Tanpa animasi (D-046). --}}
<button type="button" data-theme-toggle
    data-label-dark="{{ __('ui.theme.to_dark') }}" data-label-light="{{ __('ui.theme.to_light') }}"
    aria-label="{{ __('ui.theme.to_dark') }}" title="{{ __('ui.theme.label') }}"
    {{ $attributes->merge(['class' => 'gg-press inline-flex size-11 cursor-pointer items-center justify-center rounded-md text-strong hover:bg-surface-2']) }}>
    <x-ui.icon name="moon" class="gg-theme-icon-dark size-5" />
    <x-ui.icon name="sun" class="gg-theme-icon-light size-5" />
</button>
