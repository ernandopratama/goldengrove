{{-- Menu fitur yang belum dikerjakan (D-026): tidak dapat diklik, teks jelas, bukan hanya warna. --}}
@props(['icon' => null])
<span {{ $attributes->merge(['class' => 'flex min-h-11 cursor-not-allowed flex-wrap items-center gap-x-3 gap-y-1 rounded-md px-3 py-1.5 text-sm text-muted']) }}>
    @if ($icon) <x-ui.icon :name="$icon" /> @endif
    <span class="flex-1 whitespace-nowrap">{{ $slot }}</span>
    <x-ui.badge tone="neutral" icon="lock" class="shrink-0">{{ __('ui.coming_soon') }}</x-ui.badge>
</span>
