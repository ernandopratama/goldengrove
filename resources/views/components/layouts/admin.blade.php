{{--
    Shell area admin asli (route /app/*): navbar atas di desktop (≥ lg, D-054), bilah atas + bottom nav di HP (D-042).
    Item disaring permission (D-032). Modul operasional (Jadwal, Booking, Approval) masih PLANNED dan hanya ada di
    prototipe /dev (layouts.app), jadi tidak tampil di sini. Dipisah dari layouts.app agar perubahan prototipe tidak
    mematahkan navigasi admin. $active = kunci item aktif; $actions di kanan judul; $subnav = bilah "Pengaturan cepat".
--}}
@props(['title', 'active' => null])
@php
    $user = auth()->user();
    $items = array_values(array_filter([
        ['key' => 'home', 'icon' => 'house', 'href' => route('app.home'), 'can' => null],
        ['key' => 'players', 'icon' => 'users', 'href' => route('admin.players.index'), 'can' => 'player.manage'],
        ['key' => 'master', 'icon' => 'land-plot', 'href' => route('admin.master.index', 'courts'), 'can' => 'master.manage'],
        ['key' => 'activity', 'icon' => 'file-text', 'href' => route('admin.activity.index'), 'can' => 'activity-log.view'],
        ['key' => 'roles', 'icon' => 'lock', 'href' => route('admin.roles.index'), 'can' => 'role.manage'],
        ['key' => 'users', 'icon' => 'user', 'href' => route('admin.users.index'), 'can' => 'user.manage'],
        ['key' => 'settings', 'icon' => 'settings', 'href' => route('admin.settings.edit'), 'can' => 'settings.manage'],
    ], fn ($i) => $i['can'] === null || $user?->can($i['can'])));
    $top = array_slice($items, 0, 4);
    $topKeys = array_column($top, 'key');
    $initials = $user ? mb_strtoupper(mb_substr($user->name, 0, 2)) : '';
@endphp

<x-layouts.base :title="$title" {{ $attributes }}>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-(--gg-z-toast) focus:rounded-md focus:bg-surface focus:px-4 focus:py-2 focus:font-semibold">{{ __('nav.skip') }}</a>

    <header class="sticky top-0 z-(--gg-z-sticky) hidden border-b border-border bg-bg/95 backdrop-blur lg:block">
        <div class="flex min-h-18 items-center gap-6 px-4">
            <a href="{{ route('app.home') }}" class="shrink-0 font-display text-base font-extrabold uppercase leading-tight tracking-wide text-strong">
                Golden Grove <span class="font-script text-xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
            </a>
            <nav aria-label="{{ __('nav.main') }}" class="flex flex-1 justify-center">
                <ul class="flex items-center gap-1">
                    @foreach ($top as $item)
                        @php $on = $active === $item['key']; @endphp
                        <li>
                            <a href="{{ $item['href'] }}" @if ($on) aria-current="page" @endif
                                class="gg-press inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold {{ $on ? 'bg-primary text-on-primary' : 'text-text hover:bg-surface-2' }}">{{ __('nav.'.$item['key']) }}</a>
                        </li>
                    @endforeach
                    <li>
                        <button type="button" data-dialog-open="nav-more"
                            class="gg-press inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-full px-4 text-sm font-semibold {{ $active && ! in_array($active, $topKeys, true) ? 'bg-primary text-on-primary' : 'text-text hover:bg-surface-2' }}">
                            {{ __('nav.more') }} <x-ui.icon name="chevron-down" class="size-4 opacity-70" />
                        </button>
                    </li>
                </ul>
            </nav>
            <div class="flex shrink-0 items-center gap-2">
                <x-ui.theme-toggle class="rounded-full border border-border" />
                @if ($user)
                    <x-ui.profile-menu :name="$user->name" :detail="$user->email" :initials="$initials" :logout="route('logout')" />
                @endif
            </div>
        </div>
    </header>

    {{ $subnav ?? '' }}

    <header class="sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur lg:static lg:border-0 lg:bg-transparent lg:pt-0 lg:backdrop-blur-none">
        <div class="mx-auto flex min-h-14 w-full max-w-7xl flex-wrap items-center gap-3 px-4 lg:px-8 lg:pt-8 lg:pb-2">
            <h1 class="min-w-0 grow basis-48 break-words font-display text-lg font-bold lg:text-5xl lg:leading-tight lg:font-medium lg:tracking-tight">{{ $title }}</h1>
            {{ $actions ?? '' }}
            <x-ui.theme-toggle class="lg:hidden" />
        </div>
    </header>

    <main id="main" tabindex="-1" class="mx-auto w-full min-w-0 max-w-7xl px-4 pt-4 pb-[calc(5rem+env(safe-area-inset-bottom))] lg:px-8 lg:pb-10">
        {{ $slot }}
    </main>

    <nav aria-label="{{ __('nav.main') }}"
        class="fixed inset-x-0 bottom-0 z-(--gg-z-sticky) border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden">
        <ul class="grid grid-cols-5">
            @foreach ($top as $item)
                <li><x-app.tab-item :item="$item" :active="$active === $item['key']" /></li>
            @endforeach
            @for ($i = count($top); $i < 4; $i++) <li aria-hidden="true"></li> @endfor
            <li>
                <button type="button" data-dialog-open="nav-more"
                    class="gg-press flex min-h-16 w-full cursor-pointer flex-col items-center justify-center gap-0.5 text-xs font-semibold {{ $active && ! in_array($active, $topKeys, true) ? 'text-primary' : 'text-muted' }}">
                    <x-ui.icon name="menu" />
                    <span>{{ __('nav.more') }}</span>
                </button>
            </li>
        </ul>
    </nav>

    <x-ui.floating-actions />

    <x-ui.dialog id="nav-more" variant="side" :title="__('nav.more')">
        <nav aria-label="{{ __('nav.more') }}" class="flex flex-col gap-1">
            @foreach ($items as $item)
                <x-app.nav-item :item="$item" :active="$active === $item['key']" />
            @endforeach
            <div class="mt-3 flex flex-col gap-3 border-t border-border pt-4">
                <x-ui.lang-switch />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" icon="log-out" class="w-full">{{ __('auth.logout') }}</x-ui.button>
                </form>
            </div>
        </nav>
    </x-ui.dialog>
</x-layouts.base>
