{{--
    Shell area admin (D-042): sidebar berkelompok di desktop (≥ lg), bilah atas + bottom nav di HP.
    Item navigasi nanti disaring permission (D-032); di prototipe semua item tampil.
    $active = kunci item aktif. Item tanpa route tampil sebagai teks nonaktif.
--}}
@props(['title', 'active' => null, 'theme' => null])
@php
    // Prototipe /dev tidak memakai session, jadi pilihan bahasa/tema dibawa lewat query.
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $to = fn (string $name) => route($name, $keep);
    $approvalCount = count(\App\Support\Demo\ApprovalFixture::pending(\Carbon\CarbonImmutable::now()));
    // Halaman Booking baru memakai kunci 'new_booking' (bottom nav) dan 'new_booking_long' (sidebar/drawer).
    $isActive = fn (array $item) => $active === $item['key'] || ($active === 'new_booking' && $item['key'] === 'new_booking_long');
    $groups = [
        'operations' => [
            ['key' => 'today', 'icon' => 'house', 'href' => $to('dev.screens.today')],
            ['key' => 'schedule', 'icon' => 'calendar-days', 'href' => $to('dev.screens.schedule')],
            ['key' => 'new_booking_long', 'icon' => 'plus', 'href' => $to('dev.screens.booking.create')],
            ['key' => 'bookings', 'icon' => 'file-text', 'href' => $to('dev.screens.bookings')],
            ['key' => 'approvals', 'icon' => 'inbox', 'href' => $to('dev.screens.approvals'), 'count' => $approvalCount],
            ['key' => 'reminders', 'icon' => 'message-circle', 'href' => null],
        ],
        'finance' => [
            ['key' => 'billing', 'icon' => 'receipt', 'href' => null],
            ['key' => 'commissions', 'icon' => 'wallet', 'href' => null],
        ],
        'players' => [
            ['key' => 'players', 'icon' => 'users', 'href' => null],
        ],
        'reports' => [
            ['key' => 'reports', 'icon' => 'trending-up', 'href' => null],
        ],
        'admin' => [
            ['key' => 'settings', 'icon' => 'settings', 'href' => null],
        ],
    ];
    $bottom = [
        ['key' => 'today', 'icon' => 'house', 'href' => $to('dev.screens.today')],
        ['key' => 'schedule', 'icon' => 'calendar-days', 'href' => $to('dev.screens.schedule')],
        ['key' => 'new_booking', 'icon' => 'plus', 'href' => $to('dev.screens.booking.create'), 'primary' => true],
        ['key' => 'approvals', 'icon' => 'inbox', 'href' => $to('dev.screens.approvals'), 'count' => $approvalCount],
    ];
@endphp

<x-layouts.base :title="$title" :theme="$theme" {{ $attributes }}>
    <div class="lg:grid lg:min-h-dvh lg:grid-cols-[16.5rem_1fr]">
        {{-- Sidebar desktop --}}
        <aside class="hidden border-r border-border bg-surface lg:flex lg:flex-col">
            <div class="sticky top-0 flex max-h-dvh flex-col gap-4 overflow-y-auto p-4">
                <a href="{{ $to('dev.screens.today') }}" class="block px-2 py-1 font-display text-base font-extrabold uppercase leading-tight tracking-wide text-strong">
                    Golden Grove <span class="font-script text-xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
                </a>
                <nav aria-label="{{ __('nav.main') }}" class="flex flex-col gap-4">
                    @foreach ($groups as $group => $items)
                        <div class="flex flex-col gap-0.5">
                            <p class="px-3 text-xs font-semibold uppercase tracking-wide text-muted">{{ __('nav.groups.'.$group) }}</p>
                            @foreach ($items as $item)
                                <x-app.nav-item :item="$item" :active="$isActive($item)" />
                            @endforeach
                        </div>
                    @endforeach
                    <x-ui.coming-soon icon="trophy">{{ __('nav.competition') }}</x-ui.coming-soon>
                </nav>
                <div class="mt-auto flex items-center justify-between gap-2 border-t border-border pt-4">
                    <x-ui.lang-switch />
                    <x-ui.theme-toggle />
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-col">
            {{-- Bilah atas --}}
            <header class="sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
                <div class="flex min-h-14 items-center gap-3 px-4">
                    <h1 class="min-w-0 flex-1 truncate font-display text-lg font-bold">{{ $title }}</h1>
                    {{ $actions ?? '' }}
                    <x-ui.theme-toggle class="lg:hidden" />
                </div>
            </header>

            <p class="border-b border-border bg-accent-soft px-4 py-2 text-xs text-text">
                <x-ui.icon name="info" class="mr-1 inline size-3.5 align-[-2px]" />{{ __('nav.prototype_note') }}
            </p>

            <main class="min-w-0 flex-1 pb-[calc(5rem+env(safe-area-inset-bottom))] lg:pb-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Bottom nav HP (D-042): Hari ini, Jadwal, + Booking, Approval, Lainnya --}}
    <nav aria-label="{{ __('nav.main') }}"
        class="fixed inset-x-0 bottom-0 z-(--gg-z-sticky) border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden">
        <ul class="grid grid-cols-5">
            @foreach ($bottom as $item)
                <li><x-app.tab-item :item="$item" :active="$active === $item['key']" /></li>
            @endforeach
            <li>
                <button type="button" data-dialog-open="nav-more"
                    class="gg-press flex min-h-16 w-full cursor-pointer flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted">
                    <x-ui.icon name="menu" />
                    <span>{{ __('nav.more') }}</span>
                </button>
            </li>
        </ul>
    </nav>

    <x-ui.dialog id="nav-more" variant="drawer" :title="__('nav.more')" class="lg:hidden">
        <nav aria-label="{{ __('nav.more') }}" class="flex flex-col gap-4">
            @foreach ($groups as $group => $items)
                <div class="flex flex-col gap-0.5">
                    <p class="px-3 text-xs font-semibold uppercase tracking-wide text-muted">{{ __('nav.groups.'.$group) }}</p>
                    @foreach ($items as $item)
                        <x-app.nav-item :item="$item" :active="$isActive($item)" />
                    @endforeach
                </div>
            @endforeach
            <x-ui.coming-soon icon="trophy">{{ __('nav.competition') }}</x-ui.coming-soon>
            <div class="border-t border-border pt-4"><x-ui.lang-switch /></div>
        </nav>
    </x-ui.dialog>
</x-layouts.base>
