@php
    $user = auth()->user();
    $locale = app()->getLocale();
    // Tautan ke halaman admin yang sudah ada, disaring permission (D-032). Modul operasional masih PLANNED.
    $groups = [
        'data' => [
            ['label' => __('players.menu'), 'icon' => 'users', 'href' => route('admin.players.index'), 'can' => 'player.manage'],
            ['label' => __('master.menu'), 'icon' => 'land-plot', 'href' => route('admin.master.index', 'courts'), 'can' => 'master.manage'],
        ],
        'system' => [
            ['label' => __('roles.title'), 'icon' => 'lock', 'href' => route('admin.roles.index'), 'can' => 'role.manage'],
            ['label' => __('users.title'), 'icon' => 'user', 'href' => route('admin.users.index'), 'can' => 'user.manage'],
            ['label' => __('settings.menu'), 'icon' => 'settings', 'href' => route('admin.settings.edit'), 'can' => 'settings.manage'],
            ['label' => __('activity.menu'), 'icon' => 'file-text', 'href' => route('admin.activity.index'), 'can' => 'activity-log.view'],
        ],
    ];
    $groups = array_filter(array_map(fn ($items) => array_values(array_filter($items, fn ($l) => $user->can($l['can']))), $groups));
    $roles = $user->roles->pluck('label');
@endphp
<x-layouts.admin :title="__('auth.home.title')" active="home">
    <div class="flex flex-col gap-8">
        {{-- Sambutan: foto dekoratif milik Golden Grove di bawah lapisan gelap (teks putih tetap terbaca di dua tema). --}}
        <section aria-labelledby="home-hello" class="relative isolate flex min-h-48 flex-col justify-end gap-3 overflow-hidden rounded-xl bg-brand-deep p-5 text-on-brand-deep sm:p-8">
            <img src="{{ asset('images/hero-court.jpg') }}" alt="" width="640" height="360" decoding="async"
                class="pointer-events-none absolute inset-0 -z-20 size-full object-cover object-[50%_65%]">
            <span class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-b from-brand-deep/70 via-brand-deep/35 to-brand-deep/90" aria-hidden="true"></span>
            <p class="text-sm opacity-90">{{ now()->locale($locale)->translatedFormat('l, j F Y') }}</p>
            <h2 id="home-hello" class="break-words font-display text-3xl font-medium text-on-brand-deep sm:text-4xl">{{ __('auth.home.greeting', ['name' => $user->name]) }}</h2>
            <p class="max-w-xl opacity-90">{{ __('auth.home.body') }}</p>
            <p class="flex flex-wrap items-center gap-2 text-sm">
                <span class="opacity-90">{{ __('auth.home.roles') }}:</span>
                @forelse ($roles as $label)
                    <span class="rounded-full bg-on-brand-deep/15 px-3 py-1 font-semibold ring-1 ring-on-brand-deep/25">{{ $label }}</span>
                @empty
                    <span class="rounded-full bg-on-brand-deep/15 px-3 py-1 ring-1 ring-on-brand-deep/25">{{ __('auth.home.no_role') }}</span>
                @endforelse
            </p>
        </section>

        @foreach ($groups as $group => $links)
            <section aria-labelledby="home-{{ $group }}" class="flex flex-col gap-3">
                <h2 id="home-{{ $group }}" class="font-display text-xl font-bold text-strong">{{ __('auth.home.groups.'.$group) }}</h2>
                <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($links as $l)
                        <li>
                            <a href="{{ $l['href'] }}" class="gg-press flex min-h-16 items-center gap-3 rounded-lg border border-border bg-surface p-4 font-semibold text-strong hover:bg-surface-2">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 text-primary"><x-ui.icon :name="$l['icon']" class="size-5" /></span>
                                <span class="min-w-0 flex-1">{{ $l['label'] }}</span>
                                <x-ui.icon name="chevron-right" class="size-5 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if (app()->isLocal())
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                <a href="{{ route('home') }}" class="font-semibold text-link underline underline-offset-2">{{ __('auth.home.prototypes') }}</a>
                <span>{{ __('auth.home.prototypes_note') }}</span>
            </p>
        @endif
    </div>
</x-layouts.admin>
