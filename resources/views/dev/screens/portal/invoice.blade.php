@php
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $code = $booking['code'];
    $remaining = max(0, $booking['total'] - $booking['paid']);
@endphp

{{-- Invoice pelanggan: tema terang terkunci (dokumen cetak), tanpa menu staf dan tanpa tautan ke layar admin (SR-28). --}}
<x-layouts.base :title="__('portal.invoice.title', ['code' => $code])" theme="light" class="gg-invoice-page">
    <div class="gg-no-print sticky top-0 z-(--gg-z-sticky) border-b border-border bg-bg/95 pt-[env(safe-area-inset-top)] backdrop-blur">
        <div class="mx-auto flex max-w-md flex-wrap items-center gap-2 px-4 py-3">
            <a href="{{ route('dev.screens.portal', $keep) }}" class="inline-flex min-h-11 items-center gap-1 pr-2 text-sm font-semibold text-link">
                <x-ui.icon name="chevron-left" class="size-4" />{{ __('portal.ticket.back') }}
            </a>
            <span class="flex-1"></span>
            <x-ui.button icon="file-text" data-print>{{ __('bookings.invoice.print') }}</x-ui.button>
        </div>
    </div>

    <main class="mx-auto flex max-w-md flex-col gap-4 px-4 py-6">
        {{-- Rekening tujuan hanya bila masih ada sisa tagihan (BR-52). Nilainya dari Pengaturan, tidak ditulis di kode. --}}
        <x-booking.ticket :booking="$booking" :show-account="$remaining > 0" :heading="__('portal.invoice.heading')" />

        {{-- Riwayat pembayaran: tiap pembayaran adalah transaksi terpisah (BR-53). --}}
        <section aria-labelledby="inv-payments" class="rounded-xl border border-border bg-surface p-5">
            <h2 id="inv-payments" class="font-display text-lg font-bold text-strong">{{ __('portal.invoice.payments') }}</h2>
            @if ($booking['payments'])
                <ul class="mt-3 flex flex-col divide-y divide-border text-sm">
                    @foreach ($booking['payments'] as $pay)
                        <li class="flex items-start justify-between gap-4 py-2">
                            <p class="min-w-0">
                                <span class="tabular block font-semibold text-strong">{{ $pay['at']->locale($locale)->translatedFormat('j M Y, H.i') }}</span>
                                <span class="block text-muted">{{ $pay['method'] }}</span>
                            </p>
                            <p class="tabular shrink-0 font-semibold text-strong">{{ Money::format($pay['amount']) }}</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('portal.invoice.no_payments') }}</p>
            @endif
            <p class="mt-3 flex items-start gap-1.5 border-t border-dashed border-border pt-3 text-sm {{ $remaining > 0 ? 'font-semibold text-strong' : 'text-muted' }}">
                <x-ui.icon :name="$remaining > 0 ? 'clock' : 'circle-check'" class="mt-0.5 size-4 shrink-0" />
                {{ $remaining > 0 ? __('portal.invoice.remaining_note', ['amount' => Money::format($remaining)]) : __('portal.invoice.settled') }}
            </p>
        </section>

        <div class="gg-no-print flex flex-col gap-1 text-xs text-muted">
            <p><a href="{{ route('dev.screens.portal.ticket', array_merge($keep, ['code' => $code])) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.invoice.see_ticket') }}</a></p>
            <p>{{ __('bookings.invoice.sample_note') }}</p>
            <p>{{ __('bookings.invoice.number_note') }}</p>
            <p>{{ __('portal.ticket.link_note') }}</p>
        </div>
    </main>
</x-layouts.base>
