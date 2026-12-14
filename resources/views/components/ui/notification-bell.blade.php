{{--
    Tombol notifikasi: membuka dialog #notif-dialog (di layout). $count = jumlah semua item yang perlu tindakan.
    Lonceng berayun saat disorot (gg-bell, components.css).
--}}
@props(['count' => 0])
<button type="button" data-dialog-open="notif-dialog" aria-label="{{ __('nav.notifications') }}{{ $count > 0 ? ', '.__('nav.notifications_count', ['count' => $count]) : '' }}" title="{{ __('nav.notifications') }}"
    {{ $attributes->merge(['class' => 'gg-press gg-bell relative inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full border border-(--gg-nav-border) bg-surface-2 text-strong transition-colors duration-300 hover:bg-surface']) }}>
    <svg viewBox="0 0 448 512" class="gg-bell-icon w-[18px] fill-current" aria-hidden="true" focusable="false"><path d="M224 0c-17.7 0-32 14.3-32 32V49.9C119.5 61.4 64 124.2 64 200v33.4c0 45.4-15.5 89.5-43.8 124.9L5.3 377c-5.8 7.2-6.9 17.1-2.9 25.4S14.8 416 24 416H424c9.2 0 17.6-5.3 21.6-13.6s2.9-18.2-2.9-25.4l-14.9-18.6C399.5 322.9 384 278.8 384 233.4V200c0-75.8-55.5-138.6-128-150.1V32c0-17.7-14.3-32-32-32zm0 96h8c57.4 0 104 46.6 104 104v33.4c0 47.9 13.9 94.6 39.7 134.6H72.3C98.1 328 112 281.3 112 233.4V200c0-57.4 46.6-104 104-104h8zm64 352H224 160c0 17 6.7 33.3 18.7 45.3s28.3 18.7 45.3 18.7s33.3-6.7 45.3-18.7s18.7-28.3 18.7-45.3z"></path></svg>
    @if ($count > 0)
        <span class="tabular absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-danger px-1 text-[11px] leading-5 font-bold text-surface ring-2 ring-bg" aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</button>
