{{-- Label tab court: ikon lapangan + nomor. Nama lengkap tetap dipasang di aria-label/title tombol oleh pemanggil. Tanpa angka di nama, nama dipakai apa adanya. --}}
@props(['name'])
<x-ui.icon name="land-plot" class="size-4 shrink-0" /><span class="tabular">{{ preg_match('/\d+/', $name, $m) ? $m[0] : $name }}</span>
