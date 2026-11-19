{{-- $status: enum yang mengimplementasikan \App\Support\Ui\HasBadge (teks + tone + ikon). --}}
@props(['status'])
<x-ui.badge :tone="$status->tone()" :icon="$status->icon()" {{ $attributes }}>{{ $status->label() }}</x-ui.badge>
