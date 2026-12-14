{{--
    Shell portal pelanggan (D-014, FRONTEND_ARCHITECTURE §3a): mobile-first 360 px, satu kolom.
    Terpisah dari shell admin (SR-28): tanpa sidebar/menu staf. $active = 'slots' | 'bookings'.
    Di ≥ md kolom melebar ke 3xl; halaman memilih sendiri susunannya (daftar booking dua kolom, form tetap satu kolom).
--}}
@props(['title', 'active' => null, 'theme' => null, 'guest' => false])
@php
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $tabs = [
        ['key' => 'slots', 'icon' => 'calendar-days', 'href' => route('dev.screens.portal.slots', $keep)],
        ['key' => 'bookings', 'icon' => 'file-text', 'href' => route('dev.screens.portal', $keep)],
    ];
@endphp

<x-layouts.base :title="$title" :theme="$theme" {{ $attributes }}>
    <header class="sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex min-h-14 max-w-lg md:max-w-3xl items-center gap-2 px-4">
            <a href="{{ $tabs[0]['href'] }}" class="min-w-0 flex-1 truncate font-display text-base font-extrabold uppercase tracking-wide text-strong">
                Golden Grove <span class="font-script text-xl normal-case tracking-normal text-accent max-[399px]:hidden">{{ __('ui.brand_tagline') }}</span>
            </a>
            <x-ui.lang-switch />
            <x-ui.theme-toggle />
        </div>
        @unless ($guest)
        <nav aria-label="{{ __('portal.nav.label') }}" class="mx-auto grid max-w-lg md:max-w-3xl grid-cols-2 px-4">
            @foreach ($tabs as $tab)
                @php $on = $active === $tab['key']; @endphp
                <a href="{{ $tab['href'] }}" @if ($on) aria-current="page" @endif
                    class="flex min-h-11 items-center justify-center gap-2 border-b-2 text-sm font-semibold {{ $on ? 'border-primary text-strong' : 'border-transparent text-muted hover:text-strong' }}">
                    <x-ui.icon :name="$tab['icon']" class="size-4" />{{ __('portal.nav.'.$tab['key']) }}
                </a>
            @endforeach
        </nav>
        @endunless
    </header>

    <p class="border-b border-border bg-accent-soft px-4 py-2 text-xs text-text">
        <span class="mx-auto block max-w-lg md:max-w-3xl"><x-ui.icon name="info" class="mr-1 inline size-3.5 align-[-2px]" />{{ __('portal.prototype_note') }}</span>
    </p>

    <main class="mx-auto w-full max-w-lg md:max-w-3xl px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-4">
        {{ $slot }}
    </main>
</x-layouts.base>
