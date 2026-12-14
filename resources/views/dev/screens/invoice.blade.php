@php
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $code = $booking['code'];
@endphp

{{-- Tiket selalu tema terang: dokumen untuk dicetak dan dibagikan, bukan layar kerja. --}}
<x-layouts.base :title="__('bookings.invoice.title', ['code' => $code])" theme="light" class="gg-invoice-page">
    <div class="gg-no-print sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex max-w-md flex-wrap items-center gap-2 px-4 py-3">
            <a href="{{ route('dev.screens.bookings.show', array_merge(['code' => $code], $keep)) }}"
                class="inline-flex min-h-11 items-center gap-1 pr-2 text-sm font-semibold text-link">
                <x-ui.icon name="chevron-left" class="size-4" />{{ $code }}
            </a>
            <span class="flex-1"></span>
            <x-ui.button variant="secondary" icon="file-text" data-print>{{ __('bookings.invoice.print') }}</x-ui.button>
            <x-ui.button variant="secondary" disabled :title="__('bookings.invoice.save_image_note')">{{ __('bookings.invoice.save_image') }}</x-ui.button>
            <x-ui.button icon="message-circle" :data-toast="__('bookings.detail.saved_prototype')" data-toast-tone="info">{{ __('bookings.invoice.share') }}</x-ui.button>
        </div>
    </div>

    <main class="mx-auto max-w-md px-4 py-6">
        <x-booking.ticket :booking="$booking" />

        <div class="gg-no-print mt-4 flex flex-col gap-1 text-xs text-muted">
            <p>{{ __('bookings.invoice.sample_note') }}</p>
            <p>{{ __('bookings.invoice.number_note') }}</p>
            <p>{{ __('bookings.invoice.save_image_note') }}</p>
        </div>
    </main>
</x-layouts.base>
