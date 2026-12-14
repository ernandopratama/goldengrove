{{--
    Modal atau panel samping berbasis <dialog> bawaan browser: fokus terjebak di dalam,
    Esc menutup, lapisan teratas tanpa perang z-index (DESIGN_SYSTEM §3 "Panel samping / modal").
    Buka: tombol dengan data-dialog-open="{id}". Tutup: data-dialog-close di dalam dialog.
    variant: modal (tengah) | drawer (tengah, lebih lebar; bottom sheet di HP) | side (panel kanan, khusus "Lainnya").
--}}
@props(['id', 'title', 'variant' => 'modal'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
    {{ $attributes->merge(['class' => 'gg-dialog gg-dialog-'.$variant]) }}>
    <div class="flex max-h-[inherit] flex-col">
        <header class="flex items-start justify-between gap-3 border-b border-border px-5 py-4">
            <h2 id="{{ $id }}-title" class="min-w-0 text-lg font-bold">{{ $title }}</h2>
            <button type="button" data-dialog-close aria-label="{{ __('ui.actions.close') }}"
                class="gg-press -m-2 inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-md text-muted hover:bg-surface-2">
                <x-ui.icon name="x" />
            </button>
        </header>
        <div class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto overscroll-contain px-5 py-4">{{ $slot }}</div>
        @isset($footer)
            <footer class="flex flex-wrap justify-end gap-3 border-t border-border px-5 py-4">{{ $footer }}</footer>
        @endisset
    </div>
</dialog>
