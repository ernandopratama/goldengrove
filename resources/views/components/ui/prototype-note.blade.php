{{--
    Catatan prototipe: rujukan dokumen internal (BR/FR/OQ) dan keputusan yang belum final.
    Dipisah dari teks untuk pengguna akhir agar mudah dihapus saat layar menjadi fitur nyata.
--}}
<p {{ $attributes->merge(['class' => 'flex items-start gap-1.5 rounded-sm border border-dashed border-border px-2 py-1 text-xs text-muted']) }}>
    <x-ui.icon name="info" class="mt-px size-3.5" />
    <span><span class="font-semibold">{{ __('ui.prototype_note') }}</span> {{ $slot }}</span>
</p>
