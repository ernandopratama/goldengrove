{{--
    Saklar tema terang/gelap; pilihan disimpan di localStorage (preferensi, bukan data bisnis).
    Tombol sakelar (aria-pressed): aktif = mode terang. Tampilan siang/malam mengikuti data-theme di <html> (gg-ts-*, components.css).
--}}
<button type="button" data-theme-toggle aria-pressed="false"
    aria-label="{{ __('ui.theme.light_mode') }}" title="{{ __('ui.theme.label') }}"
    {{ $attributes->merge(['class' => 'gg-press inline-flex h-11 min-w-11 cursor-pointer items-center justify-center rounded-full outline-offset-2 focus-visible:outline-2 focus-visible:outline-primary']) }}>
    <span class="gg-ts-track" aria-hidden="true">
        <span class="gg-ts-knob"></span>
        <span class="gg-ts-deco"></span>
    </span>
</button>
