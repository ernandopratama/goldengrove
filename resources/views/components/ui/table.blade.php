{{--
    Kerangka tabel data: scroll horizontal di HP, header sticky. Kolom angka diberi class "gg-num"
    (rata kanan, angka tabular). Pencarian, filter, dan paginasi ditangani komponen Livewire pemakai.
--}}
@props(['caption' => null])
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-border bg-surface']) }}>
    <table class="gg-table w-full border-collapse text-sm">
        @if ($caption) <caption class="sr-only">{{ $caption }}</caption> @endif
        @isset($head) <thead>{{ $head }}</thead> @endisset
        <tbody>{{ $slot }}</tbody>
    </table>
    {{ $empty ?? '' }}
</div>
