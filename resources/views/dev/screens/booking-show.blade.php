@php
    use App\Domain\Booking\Enums\SessionStatus;
    use App\Support\Demo\ScheduleFixture;
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $colors = array_column(ScheduleFixture::courts(), 'color', 'name');
    $remaining = max(0, $booking['total'] - $booking['paid']);
    $changeable = $booking['status'] === SessionStatus::Scheduled;
    $code = $booking['code'];
@endphp

<x-layouts.app :title="__('bookings.detail.title', ['code' => $code])" active="bookings" :theme="$theme">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-4 px-4 py-4">
        <a href="{{ route('dev.screens.bookings', $keep) }}" class="inline-flex min-h-11 items-center gap-1 self-start text-sm font-semibold text-link">
            <x-ui.icon name="chevron-left" class="size-4" />{{ __('bookings.detail.back') }}
        </a>

        <header class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <h2 class="min-w-0 break-words text-2xl font-bold">{{ $booking['participant'] }}</h2>
            @if ($booking['payment']) <x-ui.status-badge :status="$booking['payment']" /> @endif
            <x-ui.status-badge :status="$booking['status']" />
            <p class="tabular w-full text-sm text-muted">
                <span class="font-mono font-semibold text-strong">{{ $code }}</span> ·
                {{ $booking['date']->locale($locale)->translatedFormat('l, j F Y') }} · {{ $booking['start'] }}–{{ $booking['end'] }}
            </p>
        </header>

        <div class="grid gap-4 lg:grid-cols-[1fr_20rem] lg:items-start">
            <div class="flex min-w-0 flex-col gap-4">
                {{-- Sesi per court (BR-20: satu booking bisa beberapa court) --}}
                <section aria-labelledby="bd-sessions" class="flex flex-col gap-3">
                    <h3 id="bd-sessions" class="text-lg font-bold">{{ __('bookings.detail.sessions') }}</h3>
                    @foreach ($booking['sessions'] as $s)
                        @php $billed = $s['lines'] !== [] || $s['type'] === 'academy'; @endphp
                        <article class="gg-session relative flex flex-col gap-1 overflow-hidden rounded-lg border border-border bg-surface py-3 pl-5 pr-4 text-sm" style="--court: {{ \App\Support\Ui\CourtColor::safe($colors[$s['court']] ?? null) }}">
                            <span class="gg-court-strip" aria-hidden="true"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="tabular font-semibold text-strong">{{ __('bookings.detail.session_line', ['court' => $s['court'], 'start' => $s['start'], 'end' => $s['end']]) }}</p>
                                <x-ui.status-badge :status="$s['status']" />
                            </div>
                            <p class="text-text">{{ $s['class'] }} · {{ $s['coach'] ?? __('ui.session.no_coach') }}</p>
                            @unless ($billed)
                                {{-- Sesi batal/reschedule tidak ditagih (BR-28) --}}
                                <p class="text-muted">{{ __('bookings.detail.not_billed') }}</p>
                            @endunless
                        </article>
                    @endforeach
                </section>

                {{-- Tagihan dan pembayaran (FR-39–FR-41) --}}
                <section aria-labelledby="bd-billing" class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 id="bd-billing" class="text-lg font-bold">{{ __('bookings.detail.billing') }}</h3>
                        @if ($booking['payment']) <x-ui.status-badge :status="$booking['payment']" /> @endif
                    </div>
                    <dl class="grid grid-cols-[1fr_auto] gap-y-1.5 text-sm">
                        <dt class="text-muted">{{ __('bookings.detail.total') }}</dt>
                        <dd class="tabular text-right font-semibold text-strong">{{ Money::format($booking['total']) }}</dd>
                        <dt class="text-muted">{{ __('bookings.detail.paid') }}</dt>
                        <dd class="tabular text-right">{{ Money::format($booking['paid']) }}</dd>
                        <dt class="border-t border-border pt-1.5 font-semibold text-strong">{{ __('bookings.detail.remaining') }}</dt>
                        <dd class="tabular border-t border-border pt-1.5 text-right font-bold {{ $remaining > 0 ? 'text-danger' : 'text-strong' }}">{{ Money::format($remaining) }}</dd>
                    </dl>
                    <p class="text-xs text-muted">{{ __('bookings.invoice.sample_note') }}</p>

                    <h4 class="mt-2 text-sm font-semibold text-strong">{{ __('bookings.detail.payments') }}</h4>
                    @forelse ($booking['payments'] as $p)
                        <div class="flex items-center justify-between gap-3 rounded-md bg-surface-2 px-3 py-2 text-sm">
                            <span class="tabular">{{ $p['date']->locale($locale)->translatedFormat('j M Y') }} · {{ $p['method'] }}</span>
                            <span class="tabular font-semibold text-strong">{{ Money::format($p['amount']) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-muted">{{ __('bookings.detail.no_payments') }}</p>
                    @endforelse
                    @if ($remaining > 0)
                        <x-ui.button variant="secondary" icon="wallet" data-dialog-open="pay-dialog" class="self-start">{{ __('bookings.detail.record_payment') }}</x-ui.button>
                    @endif
                </section>
            </div>

            {{-- Aksi: utama di atas, aksi merusak terpisah di bawah (DESIGN_SYSTEM §3: tombol aksi tidak berdekatan) --}}
            <aside class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4 lg:sticky lg:top-20">
                <x-ui.button :href="route('dev.screens.bookings.invoice', array_merge(['code' => $code], $keep))" icon="receipt">{{ __('bookings.detail.invoice') }}</x-ui.button>
                <x-ui.button variant="secondary" icon="message-circle" :data-toast="__('bookings.detail.saved_prototype')" data-toast-tone="info">{{ __('bookings.detail.reminder') }}</x-ui.button>
                <x-ui.button variant="secondary" icon="calendar" :disabled="! $changeable" :title="__('schedule.detail.reschedule_note')">{{ __('bookings.detail.edit') }}</x-ui.button>
                <p class="text-xs text-muted">{{ __('schedule.detail.reschedule_note') }}</p>
                <hr class="my-1 border-border">
                <x-ui.button variant="danger" icon="circle-x" :disabled="! $changeable" data-dialog-open="cancel-dialog">{{ __('bookings.detail.cancel') }}</x-ui.button>
            </aside>
        </div>
    </div>

    <x-ui.dialog id="pay-dialog" :title="__('bookings.detail.record_payment')">
        <div class="flex flex-col gap-4">
            <x-ui.field :label="__('bookings.detail.amount')" for="pay-amount" required>
                <x-ui.input id="pay-amount" inputmode="numeric" autocomplete="off" :value="$remaining" />
            </x-ui.field>
            <x-ui.field :label="__('bookings.detail.method')" for="pay-method" required>
                <x-ui.select id="pay-method">
                    @foreach (ScheduleFixture::paymentMethods() as $m) <option>{{ $m }}</option> @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('bookings.detail.pay_date')" for="pay-date" required>
                <x-ui.input id="pay-date" type="date" :value="now()->toDateString()" />
            </x-ui.field>
            <x-ui.field :label="__('bookings.detail.note')" for="pay-note">
                <x-ui.textarea id="pay-note" rows="2" />
            </x-ui.field>
            <p class="flex gap-1.5 text-xs text-muted"><x-ui.icon name="info" class="size-4 shrink-0" />{{ __('bookings.detail.dp_note') }}</p>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" data-dialog-close>{{ __('ui.actions.cancel') }}</x-ui.button>
            <x-ui.button icon="check" data-dialog-close :data-toast="__('bookings.detail.saved_prototype')" data-toast-tone="info">{{ __('ui.actions.save') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>

    {{-- Konfirmasi pembatalan: alasan wajib, tombol batal (aman) lebih dulu dan menjadi fokus awal --}}
    <x-ui.dialog id="cancel-dialog" :title="__('bookings.detail.cancel_title', ['code' => $code])">
        <div class="flex flex-col gap-4">
            <p class="text-sm text-text">{{ __('bookings.detail.cancel_body') }}</p>
            <x-ui.field :label="__('bookings.detail.cancel_reason')" for="cancel-reason" required>
                <x-ui.textarea id="cancel-reason" rows="2" required />
            </x-ui.field>
        </div>
        <x-slot:footer>
            <x-ui.button variant="secondary" data-dialog-close autofocus>{{ __('bookings.detail.keep') }}</x-ui.button>
            <x-ui.button variant="danger" icon="circle-x" data-dialog-close :data-toast="__('bookings.detail.saved_prototype')" data-toast-tone="info">{{ __('bookings.detail.cancel_confirm') }}</x-ui.button>
        </x-slot:footer>
    </x-ui.dialog>
</x-layouts.app>
