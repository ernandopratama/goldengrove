{{--
    Tombol melayang (FAB) di kanan bawah: "Booking baru" (hanya desktop; di HP sudah ada di bottom nav) dan "Ke atas"
    (muncul setelah halaman digulir). Keduanya disembunyikan saat dialog/panel samping terbuka (html:has(dialog:modal)).
    $booking = href Booking baru, null = tidak ditampilkan (mis. di halaman Booking baru sendiri atau layout tanpa modul booking).
--}}
@props(['booking' => null])
<div class="gg-fab-group pointer-events-none fixed right-4 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-(--gg-z-dropdown) flex flex-col items-end gap-3 lg:right-6 lg:bottom-6">
    <button type="button" data-to-top aria-label="{{ __('nav.to_top') }}" hidden
        class="gg-top group pointer-events-auto relative flex size-12 cursor-pointer items-center justify-center rounded-full border-2 border-primary bg-surface text-primary shadow-[inset_0_0_10px_rgb(0_0_0/0.12)]">
        <svg class="gg-top-icon size-6 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true" focusable="false"><path d="M440-160v-487L216-423l-56-57 320-320 320 320-56 57-224-224v487h-80Z"></path></svg>
        <span class="gg-top-tip pointer-events-none absolute -top-12 rounded-full bg-surface px-4 py-2 text-sm font-semibold whitespace-nowrap text-strong shadow-md ring-1 ring-border" aria-hidden="true">{{ __('nav.to_top') }}</span>
    </button>
    @if ($booking)
        <a href="{{ $booking }}" class="gg-press pointer-events-auto hidden h-12 items-center gap-2 rounded-full bg-primary px-5 text-sm font-semibold text-on-primary shadow-md hover:brightness-110 lg:inline-flex">
            <x-ui.icon name="plus" class="size-5" />{{ __('nav.new_booking_long') }}
        </a>
    @endif
</div>
