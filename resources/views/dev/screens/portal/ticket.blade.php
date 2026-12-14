@php
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $code = $booking['code'];
@endphp

{{-- Tiket pelanggan: selalu tema terang (dokumen untuk dicetak), tanpa menu staf dan tanpa tautan ke layar admin (SR-28). --}}
<x-layouts.base :title="__('bookings.invoice.title', ['code' => $code])" theme="light" class="gg-invoice-page">
    <div class="gg-no-print sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex max-w-md flex-wrap items-center gap-2 px-4 py-3">
            <a href="{{ route('dev.screens.portal', $keep) }}" class="inline-flex min-h-11 items-center gap-1 pr-2 text-sm font-semibold text-link">
                <x-ui.icon name="chevron-left" class="size-4" />{{ __('portal.ticket.back') }}
            </a>
            <span class="flex-1"></span>
            <x-ui.button icon="file-text" data-print>{{ __('bookings.invoice.print') }}</x-ui.button>
        </div>
    </div>

    <main class="mx-auto max-w-md px-4 py-6">
        {{-- Rekening tujuan hanya relevan bila masih ada sisa tagihan; tiket yang sudah lunas tidak memintanya lagi. --}}
        <x-booking.ticket :booking="$booking" :show-account="$booking['paid'] < $booking['total']" />

        <div class="gg-no-print mt-4 flex flex-col gap-1 text-xs text-muted">
            <p><a href="{{ route('dev.screens.portal.invoice', array_merge($keep, ['code' => $code])) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.ticket.see_invoice') }}</a></p>
            <p>{{ __('bookings.invoice.sample_note') }}</p>
            <p>{{ __('portal.ticket.link_note') }}</p>
            <p>{{ __('bookings.invoice.number_note') }}</p>
        </div>
    </main>
</x-layouts.base>
