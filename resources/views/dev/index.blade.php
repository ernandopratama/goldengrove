@php
    // Daftar prototipe di "/" (hanya APP_ENV=local, lihat routes/web.php). Pilihan bahasa/tema ikut ke setiap tautan.
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $theme = in_array($keep['theme'] ?? null, ['light', 'dark'], true) ? $keep['theme'] : null;
    $groups = [
        'admin' => [
            ['key' => 'today', 'icon' => 'house', 'route' => 'dev.screens.today'],
            ['key' => 'schedule', 'icon' => 'calendar-days', 'route' => 'dev.screens.schedule'],
            ['key' => 'booking_create', 'icon' => 'plus', 'route' => 'dev.screens.booking.create'],
            ['key' => 'bookings', 'icon' => 'file-text', 'route' => 'dev.screens.bookings'],
            ['key' => 'approvals', 'icon' => 'inbox', 'route' => 'dev.screens.approvals'],
        ],
        'customer' => [
            ['key' => 'portal_slots', 'icon' => 'calendar', 'route' => 'dev.screens.portal.slots'],
            ['key' => 'portal', 'icon' => 'user', 'route' => 'dev.screens.portal'],
            ['key' => 'portal_login', 'icon' => 'lock', 'route' => 'dev.screens.portal.login'],
            ['key' => 'portal_register', 'icon' => 'users', 'route' => 'dev.screens.portal.register'],
            ['key' => 'portal_book', 'icon' => 'plus', 'route' => 'dev.screens.portal.book'],
            // Kode contoh PortalFixture: booking disetujui yang masih bisa diubah (tiket, invoice, ubah jadwal).
            ['key' => 'portal_ticket', 'icon' => 'file-text', 'route' => 'dev.screens.portal.ticket', 'params' => ['code' => 'PC8N2QWE']],
            ['key' => 'portal_invoice', 'icon' => 'receipt', 'route' => 'dev.screens.portal.invoice', 'params' => ['code' => 'PC8N2QWE']],
            ['key' => 'portal_reschedule', 'icon' => 'refresh-cw', 'route' => 'dev.screens.portal.reschedule', 'params' => ['code' => 'PC8N2QWE']],
        ],
        'display' => [
            ['key' => 'tv', 'icon' => 'land-plot', 'route' => 'dev.screens.tv'],
        ],
        'foundation' => [
            ['key' => 'components', 'icon' => 'settings', 'route' => 'dev.components'],
        ],
    ];
@endphp

<x-layouts.base :title="__('prototypes.title')" :theme="$theme">
    <header class="sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex min-h-14 max-w-5xl items-center gap-2 px-4">
            <p class="min-w-0 flex-1 truncate font-display text-base font-extrabold uppercase tracking-wide text-strong">
                Golden Grove <span class="font-script text-xl normal-case tracking-normal text-accent max-[399px]:hidden">{{ __('ui.brand_tagline') }}</span>
            </p>
            <x-ui.lang-switch />
            <x-ui.theme-toggle />
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-5xl flex-col gap-8 px-4 pb-[calc(2rem+env(safe-area-inset-bottom))] pt-6">
        <div class="flex max-w-2xl flex-col gap-2">
            <h1 class="text-2xl font-bold">{{ __('prototypes.title') }}</h1>
            <p class="text-text">{{ __('prototypes.intro') }}</p>
        </div>

        @foreach ($groups as $group => $items)
            <section aria-labelledby="pg-{{ $group }}" class="flex flex-col gap-3">
                <h2 id="pg-{{ $group }}" class="text-sm font-semibold uppercase tracking-wide text-muted">{{ __('prototypes.groups.'.$group) }}</h2>
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        @php $name = __('prototypes.screens.'.$item['key'].'.name'); @endphp
                        <li>
                            <a href="{{ route($item['route'], array_merge($item['params'] ?? [], $keep)) }}" aria-label="{{ __('prototypes.open', ['name' => $name]) }}"
                                class="gg-press flex h-full items-start gap-3 rounded-lg border border-border bg-surface p-4 hover:border-primary">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-md bg-surface-2 text-primary">
                                    <x-ui.icon :name="$item['icon']" />
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col gap-1">
                                    <span class="font-semibold text-strong">{{ $name }}</span>
                                    <span class="text-sm text-muted">{{ __('prototypes.screens.'.$item['key'].'.desc') }}</span>
                                </span>
                                <x-ui.icon name="chevron-right" class="mt-0.5 size-5 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <p class="flex items-start gap-1.5 text-sm text-muted"><x-ui.icon name="info" class="mt-0.5 size-4" />{{ __('prototypes.tips') }}</p>
    </main>
</x-layouts.base>
