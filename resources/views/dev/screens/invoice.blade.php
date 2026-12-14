@php
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $code = $booking['code'];
    $remaining = max(0, $booking['total'] - $booking['paid']);
    $hours = fn (float $h) => rtrim(rtrim(number_format($h, 1, $locale === 'id' ? ',' : '.', ''), '0'), ',.');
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
        {{-- Gaya karcis milik sendiri (DESIGN_SYSTEM §3 Tiket/invoice; D-005: tidak meniru produk lain) --}}
        <article class="gg-ticket overflow-hidden rounded-xl border border-border bg-surface shadow-md">
            <header class="flex items-center gap-3 bg-primary px-5 py-4 text-on-primary">
                <img src="{{ asset('images/brand/icon-192.png') }}" alt="" width="44" height="44" class="size-11 rounded-md bg-white object-contain p-0.5">
                <div class="min-w-0">
                    <p class="font-display text-lg font-extrabold uppercase leading-none tracking-wide">Golden Grove</p>
                    <p class="font-script text-xl leading-none text-accent-soft">{{ __('ui.brand_tagline') }}</p>
                </div>
                <p class="ml-auto text-right text-xs font-semibold uppercase tracking-wide text-surface-2">{{ __('bookings.invoice.heading') }}</p>
            </header>

            <div class="flex flex-col gap-4 px-5 py-5">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('bookings.invoice.booking_id') }}</p>
                        <p class="font-mono text-2xl font-bold tracking-widest text-strong">{{ strtoupper($code) }}</p>
                    </div>
                    @if ($booking['payment']) <x-ui.status-badge :status="$booking['payment']" class="text-sm" /> @endif
                </div>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-sm">
                    <dt class="text-muted">{{ __('bookings.invoice.date') }}</dt>
                    <dd class="tabular">{{ $booking['date']->locale($locale)->translatedFormat('l, j F Y') }} · {{ $booking['start'] }}–{{ $booking['end'] }}</dd>
                    <dt class="text-muted">{{ __('bookings.col.court') }}</dt>
                    <dd>{{ implode(', ', $booking['courts']) }}</dd>
                    <dt class="text-muted">{{ __('bookings.invoice.bill_to') }}</dt>
                    <dd class="min-w-0 break-words">{{ $booking['participant'] }}</dd>
                </dl>
            </div>

            <div class="gg-perforation" aria-hidden="true"></div>

            {{-- Rincian per kode booking (BR-50) --}}
            <div class="flex flex-col gap-2 px-5 py-5 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('bookings.invoice.details') }}</p>
                @foreach ($booking['sessions'] as $s)
                    @forelse ($s['lines'] as $line)
                        <div class="flex items-start justify-between gap-4">
                            <p class="min-w-0">
                                @switch($line['kind'])
                                    @case('coaching') {{ __('bookings.invoice.line_coaching', ['class' => $s['class'], 'coach' => $s['coach'] ?? __('ui.session.no_coach'), 'pax' => $line['pax'], 'hours' => $hours($line['hours'])]) }} @break
                                    @case('academy') {{ __('bookings.invoice.line_academy', ['class' => $s['class']]) }} @break
                                    @case('court') {{ __('bookings.invoice.line_court', ['court' => $s['court'], 'hours' => $hours($line['hours'])]) }} @break
                                    @default {{ __('bookings.invoice.line_ball_boy', ['hours' => $hours($line['hours'])]) }}
                                @endswitch
                            </p>
                            <p class="tabular shrink-0">{{ Money::format($line['amount']) }}</p>
                        </div>
                    @empty
                        <div class="flex items-start justify-between gap-4 text-muted">
                            <p class="min-w-0 line-through">{{ $s['court'] }} · {{ $s['start'] }}–{{ $s['end'] }}</p>
                            <p class="shrink-0">{{ __('bookings.detail.not_billed') }}</p>
                        </div>
                    @endforelse
                @endforeach

                <dl class="mt-2 grid grid-cols-[1fr_auto] gap-y-1 border-t border-dashed border-border pt-3">
                    <dt class="font-semibold text-strong">{{ __('bookings.invoice.total') }}</dt>
                    <dd class="tabular text-right font-display text-lg font-bold text-strong">{{ Money::format($booking['total']) }}</dd>
                    <dt class="text-muted">{{ __('bookings.invoice.paid') }}</dt>
                    <dd class="tabular text-right">{{ Money::format($booking['paid']) }}</dd>
                    <dt class="font-semibold">{{ __('bookings.invoice.remaining') }}</dt>
                    <dd class="tabular text-right font-semibold {{ $remaining > 0 ? 'text-danger' : '' }}">{{ Money::format($remaining) }}</dd>
                </dl>
            </div>

            <div class="flex flex-col gap-2 bg-surface-2 px-5 py-4 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('bookings.invoice.transfer_to') }}</p>
                {{-- Nilai rekening tidak pernah ditulis di kode atau dokumen (BR-52, SR-15). --}}
                <p class="text-text">{{ __('bookings.invoice.account_placeholder') }}</p>
                <p class="mt-1 text-center text-sm font-semibold text-strong">{{ __('bookings.invoice.thanks') }}</p>
            </div>
        </article>

        <div class="gg-no-print mt-4 flex flex-col gap-1 text-xs text-muted">
            <p>{{ __('bookings.invoice.sample_note') }}</p>
            <p>{{ __('bookings.invoice.number_note') }}</p>
            <p>{{ __('bookings.invoice.save_image_note') }}</p>
        </div>
    </main>
</x-layouts.base>
