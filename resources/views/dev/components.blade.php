@php
    use App\Domain\Billing\Enums\PaymentStatus;
    use App\Domain\Booking\Enums\ApprovalStatus;
    use App\Domain\Booking\Enums\SessionStatus;
    use App\Domain\Display\Enums\CourtLiveStatus;
    use App\Domain\Players\Enums\PlayerActivityStatus;
    use App\Support\Ui\Money;

    // Data contoh fiktif. Warna court = nilai seed DESIGN_SYSTEM §2.3 (di aplikasi nyata dari master data).
    $courts = ['Court 1' => '#2F7D4B', 'Court 2' => '#3A75A8', 'Court 3' => '#7A55A3', 'Court 4' => '#D9A441'];
    $longName = 'Muhammad Rizky Pratama Wijayakusuma Hadiningrat';
    $themeUrl = fn (?string $t) => request()->fullUrlWithQuery(['theme' => $t]);
@endphp

<x-layouts.base :title="__('gallery.title')" :theme="$theme">
    <header class="border-b sm:sticky sm:top-0 sm:z-(--gg-z-sticky) border-border bg-bg/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="min-w-0">
                <p class="font-display text-lg font-extrabold uppercase tracking-wide text-strong">
                    Golden Grove <span class="font-script text-2xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
                </p>
                <h1 class="text-sm font-semibold text-muted">{{ __('gallery.title') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.lang-switch />
                <nav aria-label="{{ __('ui.theme.label') }}" class="inline-flex rounded-md border border-border bg-surface p-0.5 text-sm font-semibold">
                    @foreach (['light' => 'theme_light', 'dark' => 'theme_dark', null => 'theme_system'] as $value => $key)
                        @php $active = $theme === ($value ?: null); @endphp
                        <a href="{{ $themeUrl($value ?: null) }}" @if ($active) aria-current="true" @endif
                            class="inline-flex min-h-10 items-center rounded-[8px] px-3 {{ $active ? 'bg-primary text-on-primary' : 'text-strong hover:bg-surface-2' }}">{{ __('gallery.'.$key) }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-6">
        <p class="text-muted">{{ __('gallery.intro') }}</p>

        {{-- Tombol --}}
        <section aria-labelledby="s-buttons" class="flex flex-col gap-4">
            <h2 id="s-buttons" class="text-xl font-bold">{{ __('gallery.sections.buttons') }}</h2>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button icon="plus">{{ __('ui.actions.add_booking') }}</x-ui.button>
                <x-ui.button variant="secondary">{{ __('ui.actions.cancel') }}</x-ui.button>
                <x-ui.button variant="ghost" icon="ellipsis">{{ __('ui.actions.more') }}</x-ui.button>
                <x-ui.button variant="danger" icon="circle-x">{{ __('ui.actions.reject') }}</x-ui.button>
                <x-ui.button size="lg" icon="check">{{ __('ui.actions.approve') }}</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button disabled>{{ __('gallery.states.disabled') }}</x-ui.button>
                <x-ui.button variant="secondary" disabled>{{ __('gallery.states.disabled') }}</x-ui.button>
                <x-ui.button loading>{{ __('ui.state.saving') }}</x-ui.button>
            </div>
        </section>

        {{-- Badge status --}}
        <section aria-labelledby="s-badges" class="flex flex-col gap-4">
            <h2 id="s-badges" class="text-xl font-bold">{{ __('gallery.sections.badges') }}</h2>
            <dl class="grid gap-4 sm:grid-cols-2">
                @foreach (['session' => SessionStatus::cases(), 'payment' => PaymentStatus::cases(), 'approval' => ApprovalStatus::cases(), 'player' => PlayerActivityStatus::cases(), 'court' => CourtLiveStatus::cases()] as $group => $cases)
                    <div class="flex flex-col gap-2">
                        <dt class="text-sm font-semibold text-muted">{{ __('gallery.groups.'.$group) }}</dt>
                        <dd class="flex flex-wrap gap-2">
                            @foreach ($cases as $case) <x-ui.status-badge :status="$case" /> @endforeach
                        </dd>
                    </div>
                @endforeach
                <div class="flex flex-col gap-2">
                    <dt class="text-sm font-semibold text-muted">{{ __('gallery.groups.other') }}</dt>
                    <dd class="flex flex-wrap gap-2">
                        <x-ui.badge tone="gold">{{ __('gallery.sample.badge_gold') }}</x-ui.badge>
                        <x-ui.badge tone="accent">{{ __('gallery.sample.badge_accent') }}</x-ui.badge>
                    </dd>
                </div>
            </dl>
        </section>

        {{-- KPI --}}
        <section aria-labelledby="s-kpi" class="flex flex-col gap-4">
            <h2 id="s-kpi" class="text-xl font-bold">{{ __('gallery.sections.kpi') }}</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-ui.kpi-card :label="__('gallery.sample.kpi_sessions')" value="18" :delta="12" />
                <x-ui.kpi-card :label="__('gallery.sample.kpi_revenue')" :value="Money::format(48750000)" :delta="-4" />
                <x-ui.kpi-card :label="__('gallery.sample.kpi_occupancy')" value="72%" :delta="0" />
                <x-ui.kpi-card :label="__('gallery.sample.kpi_followup')" value="9" :hint="__('gallery.sample.kpi_followup_hint')" />
            </div>
        </section>

        {{-- Blok sesi --}}
        <section aria-labelledby="s-sessions" class="flex flex-col gap-4">
            <h2 id="s-sessions" class="text-xl font-bold">{{ __('gallery.sections.sessions') }}</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <x-schedule.session-block participant="Budi Santoso" :extra="1" :class-label="__('gallery.sample.class_private')" coach="Coach Andi" end="08.30" type="coaching" court-color="#2F7D4B" />
                <x-schedule.session-block participant="Sari Wulandari" :extra="3" :class-label="__('gallery.sample.class_rental')" end="21.00" type="rental" court-color="#3A75A8" :status="SessionStatus::Completed" />
                <x-schedule.session-block :participant="$longName" :class-label="__('gallery.sample.class_academy')" coach="Coach Bayu Prasetyo Nugroho" end="17.00" type="academy" court-color="#7A55A3" :status="SessionStatus::Rescheduled" />
                <x-schedule.session-block participant="Dewi Lestari" :extra="2" :class-label="__('gallery.sample.class_group')" end="19.30" type="coaching" court-color="#D9A441" :status="SessionStatus::Cancelled" />
            </div>
        </section>

        {{-- Live court --}}
        <section aria-labelledby="s-courts" class="flex flex-col gap-4">
            <h2 id="s-courts" class="text-xl font-bold">{{ __('gallery.sections.courts') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-schedule.court-live-card court="Court 1" :court-color="$courts['Court 1']" :status="CourtLiveStatus::Booked" :now="['time' => '18.00–19.30', 'name' => 'Budi S.']" :next="['time' => '19.30', 'name' => 'Sari W.']" />
                <x-schedule.court-live-card court="Court 2" :court-color="$courts['Court 2']" :status="CourtLiveStatus::Available" :next="['time' => '20.00', 'name' => 'Dewi L.']" />
                <x-schedule.court-live-card court="Court 3" :court-color="$courts['Court 3']" :status="CourtLiveStatus::Booked" :now="['time' => '18.00–20.00', 'name' => 'Muhammad Rizky P.']" />
                <x-schedule.court-live-card court="Court 4" :court-color="$courts['Court 4']" :status="CourtLiveStatus::Closed" />
            </div>
        </section>

        {{-- Form --}}
        <section aria-labelledby="s-forms" class="flex flex-col gap-4">
            <h2 id="s-forms" class="text-xl font-bold">{{ __('gallery.sections.forms') }}</h2>
            <form class="grid max-w-xl gap-4" onsubmit="return false" novalidate>
                <x-ui.field :label="__('gallery.sample.player')" for="g-player" :hint="__('gallery.sample.player_hint')" required>
                    <x-ui.input id="g-player" hint autocomplete="off" :value="$longName" />
                </x-ui.field>
                <x-ui.field :label="__('gallery.sample.whatsapp')" for="g-wa" :error="__('gallery.sample.whatsapp_error')" required>
                    <x-ui.input id="g-wa" error type="tel" inputmode="tel" autocomplete="tel" value="0812" />
                </x-ui.field>
                <x-ui.field :label="__('gallery.sample.class')" for="g-class">
                    <x-ui.select id="g-class">
                        <option value="">{{ __('gallery.sample.choose') }}</option>
                        <option>{{ __('gallery.sample.class_private') }}</option>
                        <option>{{ __('gallery.sample.class_group') }}</option>
                        <option>{{ __('gallery.sample.class_rental') }}</option>
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field :label="__('gallery.sample.date').' ('.__('gallery.states.disabled').')'" for="g-date">
                    <x-ui.input id="g-date" type="date" disabled value="2026-11-20" />
                </x-ui.field>
                <x-ui.switch id="g-ballboy" :label="__('gallery.sample.ball_boy')" :hint="__('gallery.sample.ball_boy_hint')" checked />
            </form>
        </section>

        {{-- Tabel --}}
        <section aria-labelledby="s-table" class="flex flex-col gap-4">
            <h2 id="s-table" class="text-xl font-bold">{{ __('gallery.sections.table') }}</h2>
            <x-ui.table :caption="__('gallery.sample.table_caption')">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('gallery.sample.col_code') }}</th>
                        <th scope="col">{{ __('gallery.sample.col_player') }}</th>
                        <th scope="col">{{ __('gallery.sample.col_status') }}</th>
                        <th scope="col" class="gg-num">{{ __('gallery.sample.col_total') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ([['K7M2QX9A', 'Budi Santoso', PaymentStatus::Paid, Money::format(400000)], ['P3HN8WZE', $longName, PaymentStatus::Partial, Money::format(1250000)], ['TT4R6YQB', 'Dewi Lestari', PaymentStatus::Unpaid, Money::format(175000)]] as [$code, $name, $status, $total])
                    <tr>
                        <td class="font-mono font-semibold">{{ $code }}</td>
                        <td class="max-w-56 truncate">{{ $name }}</td>
                        <td><x-ui.status-badge :status="$status" /></td>
                        <td class="gg-num">{{ $total }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
            <h3 class="text-sm font-semibold text-muted">{{ __('gallery.states.empty') }}</h3>
            <x-ui.table :caption="__('gallery.sample.table_caption')">
                <x-slot:empty>
                    <x-ui.empty-state :title="__('gallery.sample.empty_title')">
                        {{ __('gallery.sample.empty_body') }}
                        <x-slot:action><x-ui.button icon="plus" class="mt-2">{{ __('ui.actions.add_booking') }}</x-ui.button></x-slot:action>
                    </x-ui.empty-state>
                </x-slot:empty>
            </x-ui.table>
        </section>

        {{-- Overlay --}}
        <section aria-labelledby="s-overlays" class="flex flex-col gap-4">
            <h2 id="s-overlays" class="text-xl font-bold">{{ __('gallery.sections.overlays') }}</h2>
            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="secondary" data-dialog-open="g-modal">{{ __('gallery.sample.open_modal') }}</x-ui.button>
                <x-ui.button variant="secondary" data-dialog-open="g-drawer">{{ __('gallery.sample.open_drawer') }}</x-ui.button>
                <x-ui.button variant="secondary" icon="circle-check" :data-toast="__('gallery.sample.toast_success_msg')" data-toast-tone="success">{{ __('gallery.sample.toast_success') }}</x-ui.button>
                <x-ui.button variant="secondary" icon="triangle-alert" :data-toast="__('gallery.sample.toast_error_msg')" data-toast-tone="danger">{{ __('gallery.sample.toast_error') }}</x-ui.button>
            </div>

            <x-ui.dialog id="g-modal" :title="__('gallery.sample.modal_title')">
                <div class="flex flex-col gap-4">
                    <p class="text-muted">{{ __('gallery.sample.modal_body') }}</p>
                    <x-ui.field :label="__('gallery.sample.reason')" for="g-reason" required>
                        <x-ui.input id="g-reason" />
                    </x-ui.field>
                </div>
                <x-slot:footer>
                    <x-ui.button variant="secondary" data-dialog-close>{{ __('ui.actions.cancel') }}</x-ui.button>
                    <x-ui.button variant="danger" icon="circle-x">{{ __('ui.actions.reject') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.dialog>

            <x-ui.dialog id="g-drawer" variant="drawer" :title="__('gallery.sample.drawer_title')">
                <div class="flex flex-col gap-4">
                    <x-schedule.session-block participant="Budi Santoso" :extra="1" :class-label="__('gallery.sample.class_private')" coach="Coach Andi" end="08.30" court-color="#2F7D4B" />
                    <div class="flex flex-wrap gap-2">
                        @foreach (SessionStatus::cases() as $case) <x-ui.status-badge :status="$case" /> @endforeach
                    </div>
                    <x-ui.switch id="g-ballboy-2" :label="__('gallery.sample.ball_boy')" />
                </div>
                <x-slot:footer>
                    <x-ui.button data-dialog-close icon="check">{{ __('ui.actions.save') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.dialog>
        </section>

        {{-- Lain-lain --}}
        <section aria-labelledby="s-misc" class="flex flex-col gap-4 pb-24">
            <h2 id="s-misc" class="text-xl font-bold">{{ __('gallery.sections.misc') }}</h2>
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.lang-switch />
                <x-ui.theme-toggle />
            </div>
            <div class="max-w-xs rounded-lg border border-border bg-surface p-1">
                <x-ui.coming-soon icon="trophy">{{ __('gallery.sample.competition') }}</x-ui.coming-soon>
            </div>
            <div class="grid max-w-md gap-2" role="status" aria-label="{{ __('ui.state.loading') }}">
                <x-ui.skeleton class="h-5 w-2/3" />
                <x-ui.skeleton class="h-5 w-full" />
                <x-ui.skeleton class="h-24 w-full" />
            </div>
        </section>
    </main>
</x-layouts.base>
