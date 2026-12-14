@php
    use App\Support\Demo\ScheduleFixture;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $color = \App\Support\Ui\CourtColor::safe($court['color']);
    $slotsUrl = route('dev.screens.portal.slots', array_merge($keep, ['date' => $date->toDateString(), 'court' => $court['id']]));
@endphp

<x-layouts.portal :title="__('portal.book.title')" active="slots" :theme="$theme">
    <form class="mx-auto flex w-full max-w-lg flex-col gap-6" novalidate onsubmit="return false" data-proof-form>
        <h1 class="text-xl font-bold">{{ __('portal.book.title') }}</h1>

        @if (! $start)
            <div @if ($requested) role="alert" @endif class="flex flex-col items-start gap-3 rounded-lg border {{ $requested ? 'border-danger' : 'border-border' }} bg-surface p-4">
                <p class="flex items-start gap-2 text-sm {{ $requested ? 'text-danger' : 'text-text' }}">
                    <x-ui.icon :name="$requested ? 'triangle-alert' : 'info'" class="mt-px size-5" />{{ $requested ? __('portal.book.unavailable') : __('portal.book.no_slot') }}
                </p>
                <x-ui.button icon="calendar-days" :href="$slotsUrl">{{ __('portal.book.pick_slot') }}</x-ui.button>
            </div>
        @else
            {{-- Ringkasan jadwal terpilih (FR-79). Cek bentrok final tetap di server (BR-98). --}}
            <section aria-labelledby="pk-summary" style="--court: {{ $color }}"
                class="gg-session relative flex flex-col gap-1 overflow-hidden rounded-lg border border-border bg-surface py-4 pl-5 pr-4">
                <span class="gg-court-strip" aria-hidden="true"></span>
                <div class="flex items-start justify-between gap-3">
                    <h2 id="pk-summary" class="text-sm font-semibold text-muted">{{ __('portal.book.summary') }}</h2>
                    <a href="{{ $slotsUrl }}" class="-my-2 inline-flex min-h-11 items-center text-sm font-semibold text-link">{{ __('portal.book.change') }}</a>
                </div>
                <p class="text-lg font-bold text-strong">{{ $date->locale($locale)->translatedFormat('l, j F Y') }}</p>
                <p class="tabular text-text">{{ __('booking.start') }} {{ $start }} · {{ $court['name'] }}</p>
            </section>

            <section aria-labelledby="pk-detail" class="flex flex-col gap-4">
                <h2 id="pk-detail" class="sr-only">{{ __('portal.book.title') }}</h2>
                <x-ui.field :label="__('portal.book.end')" for="pk-end" required>
                    <x-ui.select id="pk-end" required>
                        @foreach ($ends as $m => $label)
                            <option value="{{ $m }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field :label="__('portal.book.service')" for="pk-service" required>
                    <x-ui.select id="pk-service" required data-proof-require>
                        <option value="">{{ __('booking.choose') }}</option>
                        @foreach (ScheduleFixture::classes() as $class) <option>{{ $class['name'] }}</option> @endforeach
                    </x-ui.select>
                    <x-ui.prototype-note>{{ __('portal.book.service_hint') }}</x-ui.prototype-note>
                </x-ui.field>
                <x-ui.field :label="__('portal.book.notes')" for="pk-notes">
                    <x-ui.textarea id="pk-notes" rows="2" maxlength="500" />
                </x-ui.field>
                <div class="flex items-baseline justify-between gap-3 rounded-lg border border-border bg-surface p-4">
                    <span class="font-semibold text-strong">{{ __('portal.book.price') }}</span>
                    <span class="text-sm text-muted">{{ __('portal.book.price_server') }}</span>
                </div>
                <p class="-mt-2 text-xs text-muted">{{ __('portal.book.price_note') }}</p>
                <x-ui.prototype-note>{{ __('portal.book.price_oq') }}</x-ui.prototype-note>
            </section>

            <section aria-labelledby="pk-pay" class="flex flex-col gap-4">
                <div class="flex flex-col gap-1">
                    <h2 id="pk-pay" class="text-lg font-bold">{{ __('portal.book.pay_title') }}</h2>
                    <p class="text-sm text-text">{{ __('portal.book.pay_body') }}</p>
                </div>
                <dl class="flex flex-col gap-2 rounded-lg border border-border bg-surface p-4 text-sm">
                    <dt class="text-muted">{{ __('portal.book.account') }}</dt>
                    <dd><x-ui.prototype-note>{{ __('portal.book.account_value') }}</x-ui.prototype-note></dd>
                </dl>

                {{-- Unggah bukti bayar (FR-80, DESIGN_SYSTEM §3). Validasi akhir di server (SR-31); di sini hanya cek tipe untuk umpan balik cepat. --}}
                <div class="gg-proof flex flex-col gap-2" data-proof>
                    <p id="pk-proof-label" class="text-sm font-semibold text-strong">{{ __('portal.book.proof') }} <span class="font-normal text-muted">({{ __('ui.state.required') }})</span></p>
                    <input id="pk-proof" type="file" accept="image/*,application/pdf" class="peer sr-only" required
                        aria-labelledby="pk-proof-label" aria-describedby="pk-proof-hint pk-proof-error" data-proof-input
                        data-bad-type="{{ __('portal.book.proof_bad_type') }}">
                    <label for="pk-proof" data-proof-empty
                        class="gg-press flex min-h-28 cursor-pointer flex-col items-center justify-center gap-1.5 rounded-lg border-2 border-dashed border-border bg-surface p-4 text-center hover:border-primary peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-(--gg-focus)">
                        <x-ui.icon name="upload" class="size-6 text-muted" />
                        <span class="font-semibold text-link">{{ __('portal.book.proof_choose') }}</span>
                        <span id="pk-proof-hint" class="text-sm text-muted">{{ __('portal.book.proof_hint') }}</span>
                    </label>
                    <div data-proof-preview hidden class="flex items-center gap-3 rounded-lg border border-border bg-surface p-3">
                        <img data-proof-thumb alt="" class="size-16 shrink-0 rounded-md border border-border object-cover" hidden>
                        <span data-proof-pdf class="flex size-16 shrink-0 items-center justify-center rounded-md bg-surface-2 text-muted" hidden><x-ui.icon name="file-text" class="size-8" /></span>
                        <span class="min-w-0 flex-1">
                            <span data-proof-name class="block truncate font-semibold text-strong"></span>
                            <span data-proof-size class="tabular block text-sm text-muted"></span>
                        </span>
                        <label for="pk-proof" class="gg-press inline-flex min-h-11 shrink-0 cursor-pointer items-center rounded-md border border-border px-3 text-sm font-semibold text-strong hover:bg-surface-2">{{ __('portal.book.proof_replace') }}</label>
                    </div>
                    <x-ui.prototype-note>{{ __('portal.book.proof_limit') }}</x-ui.prototype-note>
                    <p id="pk-proof-error" data-proof-error class="flex items-start gap-1.5 text-sm text-danger" hidden></p>
                </div>
                <x-ui.prototype-note>{{ __('portal.book.hold_note') }}</x-ui.prototype-note>
            </section>

            {{-- Tombol utama sticky di HP (DESIGN_SYSTEM §4 HP pelanggan). Nonaktif sampai bukti dipilih (BR-96). --}}
            <div class="sticky bottom-0 -mx-4 flex flex-col gap-2 border-t border-border bg-bg/95 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 backdrop-blur">
                <p class="text-sm text-muted" data-proof-status aria-live="polite" data-ready="{{ __('portal.book.proof_ready') }}"
                    data-need-proof="{{ __('portal.book.proof_required') }}" data-need-field="{{ __('portal.book.service_required') }}" data-need-both="{{ __('portal.book.need_both') }}">{{ __('portal.book.need_both') }}</p>
                <x-ui.button size="lg" icon="check" class="w-full" disabled data-proof-submit :data-toast="__('portal.book.submitted_prototype')" data-toast-tone="info">{{ __('portal.book.submit') }}</x-ui.button>
            </div>
        @endif
    </form>
</x-layouts.portal>
