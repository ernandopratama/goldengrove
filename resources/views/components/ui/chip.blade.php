{{--
    Pilihan berbentuk chip: radio (satu) atau checkbox (banyak), mis. pilih court atau status sesi.
    Input asli tetap ada (keyboard, form, pembaca layar); tampilan lewat .gg-chip:has(input:checked).
--}}
@props(['type' => 'checkbox', 'icon' => null, 'swatch' => null])
@php $swatch = $swatch === null ? null : \App\Support\Ui\CourtColor::safe($swatch); @endphp
<label class="gg-chip">
    <input type="{{ $type === 'radio' ? 'radio' : 'checkbox' }}" {{ $attributes->merge(['class' => 'sr-only']) }}>
    @if ($swatch)
        <span class="gg-chip-swatch" style="--court: {{ $swatch }}" aria-hidden="true"></span>
    @elseif ($icon)
        <x-ui.icon :name="$icon" class="size-4" />
    @endif
    <span class="truncate">{{ $slot }}</span>
    <x-ui.icon name="check" class="gg-chip-check size-4" />
</label>
