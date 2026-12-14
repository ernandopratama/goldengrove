@php
    use App\Domain\Billing\Enums\PaymentStatus;
    use App\Support\Demo\ScheduleFixture;

    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $times = [];
    for ($m = ScheduleFixture::OPEN_MINUTE; $m <= ScheduleFixture::CLOSE_MINUTE; $m += ScheduleFixture::SLOT_MINUTES) {
        $times[$m] = sprintf('%02d.%02d', intdiv($m, 60), $m % 60);
    }
    $startMinute = $start ? array_search($start, $times, true) : null;
    $endDefault = $startMinute !== null ? min($startMinute + 60, ScheduleFixture::CLOSE_MINUTE) : null;
    $methods = ScheduleFixture::paymentMethods();
@endphp

<x-layouts.app :title="__('booking.title')" active="new_booking" :theme="$theme">
    <form class="mx-auto flex w-full max-w-xl flex-col gap-6 px-4 pt-4 lg:grid lg:max-w-5xl lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-8 lg:px-8" data-booking-form novalidate onsubmit="return false"
        data-summary-tpl="{{ __('booking.summary') }}" data-summary-empty="{{ __('booking.summary_empty') }}">
        {{-- Kolom isian; di ≥ lg ringkasan pindah ke kolom kanan yang menempel (susunan Stitch, hanya tata letak). --}}
        <div class="flex min-w-0 flex-col gap-6">

        @if ($conflict)
            {{-- Bentrok diblokir server; pesan menyebut court/coach dan jam (BR-23–BR-25, DESIGN_SYSTEM §3 Toast) --}}
            <div role="alert" class="flex flex-col gap-3 rounded-lg border border-danger bg-surface p-4">
                <p class="flex items-center gap-2 font-bold text-danger"><x-ui.icon name="triangle-alert" />{{ __('booking.conflict_title') }}</p>
                <ul class="list-disc pl-5 text-sm text-text">
                    <li>{{ __('booking.conflict_court') }}</li>
                    <li>{{ __('booking.conflict_coach') }}</li>
                </ul>
                <x-ui.switch id="b-override" :label="__('booking.override')" :hint="__('booking.override_hint')" data-reveal="b-override-box" />
                <div id="b-override-box" hidden>
                    <x-ui.field :label="__('booking.override_reason')" for="b-override-reason" required>
                        <x-ui.textarea id="b-override-reason" rows="2" />
                    </x-ui.field>
                </div>
            </div>
        @endif

        <section aria-labelledby="b-when" class="flex flex-col gap-4">
            <h2 id="b-when" class="text-lg font-bold">{{ __('booking.sections.when') }}</h2>
            <x-ui.field :label="__('booking.date')" for="b-date" required>
                <x-ui.input id="b-date" type="date" :value="$date->toDateString()" required />
            </x-ui.field>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.field :label="__('booking.start')" for="b-start" required>
                    <x-ui.select id="b-start" data-minutes required>
                        <option value="">{{ __('booking.choose') }}</option>
                        @foreach (array_slice($times, 0, -1, true) as $m => $label)
                            <option value="{{ $m }}" @selected($m === $startMinute)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field :label="__('booking.end')" for="b-end" required>
                    <x-ui.select id="b-end" data-minutes required>
                        <option value="">{{ __('booking.choose') }}</option>
                        @foreach (array_slice($times, 1, null, true) as $m => $label)
                            <option value="{{ $m }}" @selected($m === $endDefault)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
            </div>
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1.5 text-sm font-semibold text-strong">{{ __('booking.courts') }} <span class="font-normal text-muted">({{ __('ui.state.required') }})</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($courts as $court)
                        <x-ui.chip name="courts[]" value="{{ $court['id'] }}" :swatch="$court['color']" :checked="$court['id'] === $courtId" data-court-chip>{{ $court['name'] }}</x-ui.chip>
                    @endforeach
                </div>
                <p class="text-sm text-muted">{{ __('booking.courts_hint') }}</p>
            </fieldset>
        </section>

        <section aria-labelledby="b-who" class="flex flex-col gap-4">
            <h2 id="b-who" class="text-lg font-bold">{{ __('booking.sections.who') }}</h2>
            <x-ui.field :label="__('booking.class')" for="b-class" required>
                <x-ui.select id="b-class" required>
                    <option value="">{{ __('booking.choose') }}</option>
                    @foreach (ScheduleFixture::classes() as $class) <option>{{ $class['name'] }}</option> @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('booking.coach')" for="b-coach">
                <x-ui.select id="b-coach">
                    <option value="">{{ __('booking.no_coach') }}</option>
                    @foreach (ScheduleFixture::coaches() as $coach) <option>{{ $coach }}</option> @endforeach
                </x-ui.select>
            </x-ui.field>

            {{-- Autocomplete sementara memakai datalist bawaan; versi final memakai pencarian server (Livewire). --}}
            <datalist id="b-players">
                @foreach (ScheduleFixture::players() as $player) <option value="{{ $player }}"></option> @endforeach
            </datalist>
            <x-ui.field :label="__('booking.player1')" for="b-player1" :hint="__('booking.player1_hint')" required>
                <x-ui.input id="b-player1" hint list="b-players" autocomplete="off" autocapitalize="words" enterkeyhint="next" required />
            </x-ui.field>
            <x-ui.switch id="b-newplayer" :label="__('booking.new_player')" :hint="__('booking.new_player_hint')" data-reveal="b-newplayer-box" />
            <div id="b-newplayer-box" class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-4" hidden>
                <x-ui.field :label="__('booking.new_player_name')" for="b-np-name" required>
                    <x-ui.input id="b-np-name" autocomplete="off" autocapitalize="words" />
                </x-ui.field>
                <x-ui.field :label="__('booking.new_player_wa')" for="b-np-wa" :hint="__('booking.new_player_wa_hint')" required>
                    <x-ui.input id="b-np-wa" hint type="tel" inputmode="tel" autocomplete="off" placeholder="08…" />
                </x-ui.field>
            </div>
            <details class="rounded-lg border border-border bg-surface">
                <summary class="flex min-h-11 cursor-pointer items-center px-4 text-sm font-semibold text-strong">{{ __('booking.other_players') }}</summary>
                <div class="flex flex-col gap-4 px-4 pb-4">
                    @foreach ([2, 3, 4] as $n)
                        <x-ui.field :label="__('booking.player_n', ['n' => $n])" for="b-player{{ $n }}">
                            <x-ui.input id="b-player{{ $n }}" list="b-players" autocomplete="off" autocapitalize="words" />
                        </x-ui.field>
                    @endforeach
                </div>
            </details>
            <x-ui.switch id="b-ballboy" :label="__('booking.ball_boy')" :hint="__('booking.ball_boy_hint')" />
        </section>

        <section aria-labelledby="b-pay" class="flex flex-col gap-4">
            <h2 id="b-pay" class="text-lg font-bold">{{ __('booking.sections.payment') }}</h2>
            <fieldset>
                <legend class="mb-2 text-sm font-semibold text-strong">{{ __('booking.payment_status') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (PaymentStatus::cases() as $case)
                        <x-ui.chip type="radio" name="payment" value="{{ $case->value }}" :icon="$case->icon()" :checked="$case === PaymentStatus::Unpaid">{{ $case->label() }}</x-ui.chip>
                    @endforeach
                </div>
            </fieldset>
            <x-ui.field :label="__('booking.payment_method')" for="b-method">
                <x-ui.select id="b-method">
                    <option value="">{{ __('booking.choose') }}</option>
                    @foreach ($methods as $method) <option>{{ $method }}</option> @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('booking.court_discount')" for="b-discount" :hint="__('booking.court_discount_hint')">
                <x-ui.select id="b-discount" hint><option>{{ __('booking.none') }}</option></x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('booking.package')" for="b-package" :hint="__('booking.package_hint')">
                <x-ui.select id="b-package" hint disabled><option>{{ __('booking.none') }}</option></x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('booking.promo')" for="b-promo" :hint="__('booking.promo_hint')">
                <x-ui.input id="b-promo" hint disabled autocapitalize="characters" />
            </x-ui.field>
        </section>

        <section aria-labelledby="b-extra" class="flex flex-col gap-4">
            <h2 id="b-extra" class="text-lg font-bold">{{ __('booking.sections.extra') }}</h2>
            <x-ui.field :label="__('booking.channel')" for="b-channel">
                <x-ui.select id="b-channel">
                    <option value="">{{ __('booking.choose') }}</option>
                    <option>AYO</option>
                </x-ui.select>
            </x-ui.field>
            <x-ui.field :label="__('booking.notes')" for="b-notes">
                <x-ui.textarea id="b-notes" />
            </x-ui.field>
            @unless ($conflict)
                <a href="{{ route('dev.screens.booking.create', $keep + ['demo' => 'conflict']) }}" class="text-sm font-semibold text-link underline underline-offset-2">{{ __('booking.demo_conflict') }}</a>
            @endunless
        </section>

        </div>

        {{-- Ringkasan + simpan: menempel di atas bottom nav di HP, kartu di kolom kanan di desktop (DESIGN_SYSTEM §3) --}}
        <div class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-(--gg-z-sticky) -mx-4 mt-2 border-t border-border bg-surface/95 px-4 py-3 backdrop-blur lg:top-24 lg:bottom-auto lg:mx-0 lg:mt-0 lg:rounded-lg lg:border lg:bg-surface lg:p-4">
            <div class="flex items-center gap-3 lg:flex-col lg:items-stretch">
                <div class="min-w-0 flex-1">
                    <p class="tabular truncate text-sm font-semibold text-strong lg:whitespace-normal" data-summary aria-live="polite">{{ __('booking.summary_empty') }}</p>
                    <p class="truncate text-xs text-muted" title="{{ __('booking.total_note') }}">{{ __('booking.total') }}: {{ __('booking.total_server') }}</p>
                </div>
                <x-ui.button size="lg" icon="check" :data-toast="__('booking.saved_prototype')" data-toast-tone="info">{{ __('booking.save') }}</x-ui.button>
            </div>
        </div>
    </form>
</x-layouts.app>
