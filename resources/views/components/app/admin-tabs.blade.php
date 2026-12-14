{{--
    Bilah "Pengaturan cepat" halaman admin (referensi Stitch, hanya susunan): pil yang di-scroll
    horizontal di HP. Item disaring permission (D-032); label teks selalu tampil.
--}}
@props(['active' => null])
@php
    $items = array_filter([
        ['key' => 'master', 'can' => 'master.manage', 'href' => fn () => route('admin.master.index', 'courts')],
        ['key' => 'roles', 'can' => 'role.manage', 'href' => fn () => route('admin.roles.index')],
        ['key' => 'activity', 'can' => 'activity-log.view', 'href' => fn () => route('admin.activity.index')],
        ['key' => 'users', 'can' => 'user.manage', 'href' => fn () => route('admin.users.index')],
        ['key' => 'settings', 'can' => 'settings.manage', 'href' => fn () => route('admin.settings.edit')],
    ], fn ($i) => auth()->user()?->can($i['can']));
@endphp
@if ($items)
    <nav aria-label="{{ __('nav.quick_settings') }}" class="border-b border-border bg-surface-2/60">
        <ul class="flex items-center gap-1 overflow-x-auto px-4 py-1.5">
            <li class="shrink-0 pe-2 text-xs font-semibold uppercase tracking-wide text-muted">{{ __('nav.quick_settings') }}</li>
            @foreach ($items as $item)
                @php $on = $active === $item['key']; @endphp
                <li class="shrink-0">
                    <a href="{{ $item['href']() }}" @if ($on) aria-current="page" @endif
                        class="gg-press inline-flex min-h-11 items-center rounded-full px-4 text-sm font-semibold {{ $on ? 'bg-primary text-on-primary' : 'text-text hover:bg-surface-2' }}">{{ __('nav.'.$item['key']) }}</a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
