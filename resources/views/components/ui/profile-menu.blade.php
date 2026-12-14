{{--
    Menu profil (dropdown) dari avatar navbar. Pengungkapan sederhana (bukan role=menu): tombol aria-expanded + panel.
    Tutup dengan klik di luar atau Esc (skrip data-menu di app.js).
    $name, $detail (baris kecil di bawah nama), $initials; $logout = URL POST keluar, null = fitur belum ada (tampil "Segera hadir").
--}}
@props(['name', 'detail' => null, 'initials', 'logout' => null])
<div data-menu class="relative">
    <button type="button" data-menu-toggle aria-haspopup="true" aria-expanded="false" aria-controls="profile-menu-panel"
        aria-label="{{ __('nav.account_menu') }}: {{ $name }}" title="{{ $name }}"
        class="gg-press flex size-11 cursor-pointer items-center justify-center rounded-full bg-gold font-display text-sm font-bold text-on-gold outline-offset-2 focus-visible:outline-2 focus-visible:outline-primary">{{ $initials }}</button>
    <div id="profile-menu-panel" data-menu-panel hidden
        class="gg-menu-panel absolute top-[calc(100%+0.5rem)] right-0 z-(--gg-z-dropdown) w-72 origin-top-right rounded-xl border border-border bg-surface p-2 text-sm shadow-md">
        <div class="flex items-center gap-3 rounded-lg p-2">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gold font-display text-sm font-bold text-on-gold" aria-hidden="true">{{ $initials }}</span>
            <span class="min-w-0">
                <span class="block truncate font-semibold text-strong">{{ $name }}</span>
                @if ($detail)<span class="block truncate text-xs text-muted">{{ $detail }}</span>@endif
            </span>
        </div>
        <div class="my-1 border-t border-border"></div>
        <x-ui.coming-soon icon="user">{{ __('nav.profile') }}</x-ui.coming-soon>
        <div class="flex items-center justify-between gap-3 px-3 py-2">
            <span class="font-semibold text-strong">{{ __('ui.language.label') }}</span>
            <x-ui.lang-switch />
        </div>
        <div class="my-1 border-t border-border"></div>
        @if ($logout)
            <form method="POST" action="{{ $logout }}">
                @csrf
                <button type="submit" class="gg-press flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-md px-3 text-start font-semibold text-danger hover:bg-surface-2">
                    <x-ui.icon name="log-out" />{{ __('auth.logout') }}
                </button>
            </form>
        @else
            <x-ui.coming-soon icon="log-out">{{ __('auth.logout') }}</x-ui.coming-soon>
        @endif
    </div>
</div>
