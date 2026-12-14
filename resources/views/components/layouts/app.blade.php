{{--
    Shell area admin: navbar atas di desktop (≥ lg, D-054), bilah atas + bottom nav di HP (D-042).
    Item navigasi nanti disaring permission (D-032); di prototipe semua item tampil.
    $active = kunci item aktif. Item tanpa route tampil sebagai teks nonaktif.
--}}
@props(['title', 'active' => null, 'theme' => null])
@php
    // Prototipe /dev tidak memakai session, jadi pilihan bahasa/tema dibawa lewat query.
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $to = fn (string $name) => route($name, $keep);
    $approvalCount = count(\App\Support\Demo\ApprovalFixture::pending(\Carbon\CarbonImmutable::now()));
    // Notifikasi (lonceng): ringkasan hal yang perlu tindakan, dari fixture yang sama dengan kartu "Perlu tindakan" di Hari ini.
    $nowAt = \Carbon\CarbonImmutable::now();
    $unpaidCount = count(array_filter(\App\Support\Demo\BookingFixture::all($nowAt), [\App\Support\Demo\BookingFixture::class, 'isOutstanding']));
    $reminderCount = count(array_filter(
        \App\Support\Demo\ScheduleFixture::sessionsFor($nowAt->startOfDay()->addDay(), $nowAt),
        fn ($s) => $s['status']->isActive(),
    ));
    $notifications = array_values(array_filter([
        ['icon' => 'inbox', 'title' => __('today.kpi.approvals'), 'sub' => __('today.approvals_sub'), 'count' => $approvalCount, 'href' => $to('dev.screens.approvals')],
        ['icon' => 'receipt', 'title' => __('today.see_unpaid', ['count' => $unpaidCount]), 'sub' => null, 'count' => $unpaidCount, 'href' => route('dev.screens.bookings', $keep + ['payment' => 'outstanding'])],
        ['icon' => 'message-circle', 'title' => __('today.reminders_short'), 'sub' => __('today.reminders_pending', ['count' => $reminderCount]), 'count' => $reminderCount, 'href' => null],
    ], fn ($n) => $n['count'] > 0));
    $notifTotal = array_sum(array_column($notifications, 'count'));
    // Halaman Booking baru memakai kunci 'new_booking' (bottom nav) dan 'new_booking_long' (panel Lainnya).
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
    // Navbar desktop: item utama; sisanya lewat panel "Lainnya".
    $top = array_values(array_filter($groups['operations'], fn ($i) => in_array($i['key'], ['today', 'schedule', 'bookings', 'approvals'], true)));
    $bottom = [
        ['key' => 'today', 'icon' => 'house', 'href' => $to('dev.screens.today')],
        ['key' => 'schedule', 'icon' => 'calendar-days', 'href' => $to('dev.screens.schedule')],
        ['key' => 'new_booking', 'icon' => 'plus', 'href' => $to('dev.screens.booking.create'), 'primary' => true],
        ['key' => 'approvals', 'icon' => 'inbox', 'href' => $to('dev.screens.approvals'), 'count' => $approvalCount],
    ];
@endphp

<x-layouts.base :title="$title" :theme="$theme" {{ $attributes }}>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-(--gg-z-toast) focus:rounded-md focus:bg-surface focus:px-4 focus:py-2 focus:font-semibold">{{ __('nav.skip') }}</a>

    {{-- Pita prototipe: paling atas, tampil 3 detik lalu menutup sendiri (skrip data-auto-dismiss). --}}
    <div data-auto-dismiss="3000" class="gg-banner" role="status">
        <p class="min-h-0 overflow-hidden border-b border-border bg-accent-soft px-4 text-xs text-text">
            <span class="block py-2"><x-ui.icon name="info" class="mr-1 inline size-3.5 align-[-2px]" />{{ __('nav.prototype_note') }}</span>
        </p>
    </div>

    {{-- Navbar desktop (≥ lg, D-054): merek, item utama berbentuk pil, item lain di panel "Lainnya". --}}
    <header class="sticky top-0 z-(--gg-z-sticky) hidden border-b border-border bg-bg/95 backdrop-blur lg:block">
        <div class="flex min-h-18 items-center gap-4 px-4 xl:gap-6">
            <a href="{{ $to('dev.screens.today') }}" class="shrink-0 font-display text-base font-extrabold uppercase leading-tight tracking-wide text-strong">
                Golden Grove <span class="hidden font-script text-xl normal-case tracking-normal text-accent xl:inline">{{ __('ui.brand_tagline') }}</span>
            </a>
            <nav aria-label="{{ __('nav.main') }}" class="flex flex-1 justify-center">
                <ul class="flex items-center gap-2 xl:gap-3">
                    @foreach ($top as $item)
                        @php $on = $isActive($item); @endphp
                        <li>
                            <a href="{{ $item['href'] }}" @if ($on) aria-current="page" @endif
                                class="gg-press inline-flex min-h-11 items-center gap-2 rounded-full border px-3 text-sm font-semibold whitespace-nowrap xl:px-4 {{ $on ? 'border-transparent bg-primary text-on-primary' : 'border-(--gg-nav-border) text-text hover:bg-surface-2' }}">
                                {{ __('nav.'.$item['key']) }}
                                @isset($item['count'])
                                    <span class="tabular rounded-full px-1.5 text-xs {{ $on ? 'bg-on-primary text-primary' : 'bg-warning-bg text-warning-text' }}" aria-hidden="true">{{ $item['count'] }}</span>
                                    <span class="sr-only">{{ __('nav.approvals_count', ['count' => $item['count']]) }}</span>
                                @endisset
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <button type="button" data-dialog-open="nav-more"
                            class="gg-press inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-full border border-(--gg-nav-border) px-3 text-sm font-semibold whitespace-nowrap text-text hover:bg-surface-2 xl:px-4">
                            {{ __('nav.more') }} <x-ui.icon name="chevron-down" class="size-4 text-muted" />
                        </button>
                    </li>
                </ul>
            </nav>
            <div class="flex shrink-0 items-center gap-4">
                <x-ui.notification-bell :count="$notifTotal" />
                <x-ui.theme-toggle />
                {{-- Akun belum ada di prototipe: menu berisi contoh akun; profil dan keluar belum tersedia. --}}
                <x-ui.profile-menu :name="__('nav.demo_user')" :detail="__('nav.demo_user_detail')" initials="AD" />
            </div>
        </div>
    </header>

    {{-- Judul halaman: bilah lengket di HP, judul besar di desktop. $actions tampil di kanan judul. --}}
    <header class="sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur lg:static lg:border-0 lg:bg-transparent lg:pt-0 lg:backdrop-blur-none">
        <div class="flex min-h-14 flex-wrap items-center gap-3 px-4 lg:pt-8 lg:pb-2">
            <h1 class="min-w-0 flex-1 truncate font-display text-lg font-bold lg:text-5xl lg:leading-tight lg:font-medium lg:tracking-tight">{{ $title }}</h1>
            {{ $actions ?? '' }}
            <x-ui.notification-bell :count="$notifTotal" class="lg:hidden" />
            <x-ui.theme-toggle class="lg:hidden" />
        </div>
    </header>

    <main id="main" tabindex="-1" class="min-w-0 pb-[calc(5rem+env(safe-area-inset-bottom))] lg:pb-10">
        {{ $slot }}
    </main>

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

    <x-ui.floating-actions :booking="$active === 'new_booking' ? null : $to('dev.screens.booking.create')" />

    {{-- Notifikasi: ringkasan hal yang perlu tindakan (data contoh), tiap baris menuju layar terkait. --}}
    <x-ui.dialog id="notif-dialog" :title="__('nav.notifications')">
        @if ($notifications)
            <ul class="flex flex-col gap-2">
                @foreach ($notifications as $n)
                    <li>
                        @if ($n['href'])
                            <a href="{{ $n['href'] }}" class="gg-press flex items-center gap-3 rounded-lg border border-border bg-surface-2/60 p-3 hover:bg-surface-2">
                        @else
                            <div class="flex items-center gap-3 rounded-lg border border-border bg-surface-2/60 p-3">
                        @endif
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface text-strong ring-1 ring-border"><x-ui.icon :name="$n['icon']" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-strong">{{ $n['title'] }}</span>
                                @if ($n['sub'])<span class="block text-sm text-muted">{{ $n['sub'] }}</span>@endif
                            </span>
                            <span class="tabular rounded-full bg-warning-bg px-2 py-0.5 text-xs font-semibold text-warning-text">{{ $n['count'] }}</span>
                            @if ($n['href'])<x-ui.icon name="chevron-right" class="size-5 shrink-0 text-muted" />@endif
                        @if ($n['href'])
                            </a>
                        @else
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-muted">{{ __('nav.notifications_empty') }}</p>
        @endif
    </x-ui.dialog>

    <x-ui.dialog id="nav-more" variant="side" :title="__('nav.more')">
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
