{{--
    Isi tiket/invoice (DESIGN_SYSTEM §3 Tiket/invoice, BR-50): kop merek, data booking, rincian per sesi, total, rekening.
    Dipakai invoice admin dan tiket pelanggan agar tampilannya sama. $booking mengikuti struktur BookingFixture.
    Nilai rekening tidak pernah ditulis di sini (BR-52, SR-15).
--}}
@props(['booking', 'showAccount' => true, 'heading' => null])
@php
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $code = $booking['code'];
    $remaining = max(0, $booking['total'] - $booking['paid']);
    $hours = fn (float $h) => rtrim(rtrim(number_format($h, 1, $locale === 'id' ? ',' : '.', ''), '0'), ',.');
@endphp
{{-- Gaya karcis milik sendiri (DESIGN_SYSTEM §3 Tiket/invoice; D-005: tidak meniru produk lain) --}}
<article class="gg-ticket overflow-hidden rounded-xl border border-border bg-surface shadow-md">
    <header class="flex items-center gap-3 bg-primary px-5 py-4 text-on-primary">
        <img src="{{ asset('images/brand/icon-192.png') }}" alt="" width="44" height="44" class="size-11 rounded-md bg-white object-contain p-0.5">
        <div class="min-w-0">
            <p class="font-display text-lg font-extrabold uppercase leading-none tracking-wide">Golden Grove</p>
            <p class="font-script text-xl leading-none text-accent-soft">{{ __('ui.brand_tagline') }}</p>
        </div>
        <p class="ml-auto text-right text-xs font-semibold uppercase tracking-wide text-surface-2">{{ $heading ?? __('bookings.invoice.heading') }}</p>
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
                            @case('coaching')
                            {{-- Coach belum diketahui (tiket pelanggan self-booking): baris tanpa nama coach, bukan "Tanpa coach". --}}
                            @if ($s['coach_open'] ?? false) {{ __('bookings.invoice.line_coaching_open', ['class' => $s['class'], 'pax' => $line['pax'], 'hours' => $hours($line['hours'])]) }}
                            @else {{ __('bookings.invoice.line_coaching', ['class' => $s['class'], 'coach' => $s['coach'] ?? __('ui.session.no_coach'), 'pax' => $line['pax'], 'hours' => $hours($line['hours'])]) }} @endif
                            @break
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
        @if ($showAccount)
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('bookings.invoice.transfer_to') }}</p>
            {{-- Nilai rekening tidak pernah ditulis di kode atau dokumen (BR-52, SR-15). --}}
            <p class="text-text">{{ __('bookings.invoice.account_placeholder') }}</p>
        @endif
        <p class="@if ($showAccount) mt-1 @endif text-center text-sm font-semibold text-strong">{{ __('bookings.invoice.thanks') }}</p>
    </div>
</article>
