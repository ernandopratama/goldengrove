@php
    use App\Domain\Billing\Enums\PaymentStatus;
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $listUrl = fn (array $p) => route('dev.screens.bookings', array_filter(array_merge($keep, ['q' => $q !== '' ? $q : null, 'payment' => $outstanding ? 'outstanding' : $payment?->value], $p), fn ($v) => $v !== null));
    $showUrl = fn (string $code) => route('dev.screens.bookings.show', array_merge(['code' => $code], $keep));
    $when = fn (array $b) => $b['date']->locale($locale)->translatedFormat('D, j M').' · '.$b['start'].'–'.$b['end'];
@endphp

<x-layouts.app :title="__('bookings.title')" active="bookings" :theme="$theme">
    <div class="flex flex-col gap-4 px-4 py-4">
        {{-- Ringkasan seluruh data contoh (bukan hasil filter). Tanpa pembanding periode: tidak ada data historis. --}}
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <x-ui.kpi-card :label="__('bookings.kpi.total')" :value="$summary['total']" :hint="__('bookings.range_note')" />
            <a href="{{ route('dev.screens.approvals', $keep) }}" class="gg-press rounded-lg focus-visible:outline-2">
                <x-ui.kpi-card :label="__('bookings.kpi.pending')" :value="$summary['pending']" :hint="__('bookings.kpi.pending_hint')" class="h-full" />
            </a>
            <a href="{{ $listUrl(['payment' => 'outstanding']) }}" class="gg-press rounded-lg focus-visible:outline-2">
                <x-ui.kpi-card :label="__('bookings.kpi.outstanding')" :value="$summary['outstanding']" :hint="__('bookings.kpi.outstanding_hint')" class="h-full" />
            </a>
            <x-ui.kpi-card :label="__('bookings.kpi.cancelled')" :value="$summary['cancelled']" />
        </div>

        {{-- Pencarian dan filter (DESIGN_SYSTEM §3 Tabel data) --}}
        <form method="get" action="{{ route('dev.screens.bookings') }}" role="search" class="flex gap-2">
            @foreach ($keep + ['payment' => $outstanding ? 'outstanding' : $payment?->value] as $name => $value)
                @if ($value !== null && $value !== '') <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endif
            @endforeach
            <label for="bk-q" class="sr-only">{{ __('bookings.search') }}</label>
            <div class="relative min-w-0 flex-1">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-muted" />
                <input id="bk-q" name="q" type="search" value="{{ $q }}" maxlength="50" placeholder="{{ __('bookings.search') }}"
                    enterkeyhint="search" autocomplete="off" class="gg-control pl-10">
            </div>
            <x-ui.button type="submit" variant="secondary">{{ __('bookings.search_button') }}</x-ui.button>
        </form>

        <nav aria-label="{{ __('bookings.filter_payment') }}" class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
            @php $outstandingActive = $outstanding; @endphp
            @foreach ([null, 'outstanding', ...PaymentStatus::cases()] as $case)
                @php
                    $isOutstanding = $case === 'outstanding';
                    $active = $isOutstanding ? $outstandingActive : (! $outstandingActive && $payment === $case);
                    $value = $isOutstanding ? 'outstanding' : $case?->value;
                @endphp
                <a href="{{ $listUrl(['payment' => $value]) }}" @if ($active) aria-current="true" @endif
                    class="gg-chip shrink-0 {{ $active ? '!border-primary !bg-surface-2 !text-strong shadow-[inset_0_0_0_1px_var(--gg-primary)]' : '' }}">
                    @if ($isOutstanding) <x-ui.icon name="receipt" class="size-4" /> @elseif ($case) <x-ui.icon :name="$case->icon()" class="size-4" /> @endif
                    {{ $isOutstanding ? __('bookings.outstanding') : ($case ? $case->label() : __('bookings.all')) }}
                </a>
            @endforeach
        </nav>

        <p class="text-sm text-muted" aria-live="polite">
            {{ trans_choice('bookings.count', count($bookings), ['count' => count($bookings)]) }} · {{ __('bookings.range_note') }}
        </p>

        @if ($bookings === [])
            <div class="rounded-lg border border-border bg-surface">
                <x-ui.empty-state icon="search" :title="__('bookings.empty_title')">
                    {{ __('bookings.empty_body') }}
                    <x-slot:action>
                        <x-ui.button variant="secondary" :href="route('dev.screens.bookings', $keep)" class="mt-2">{{ __('bookings.reset') }}</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            </div>
        @else
            {{-- HP/tablet: kartu (ui-ux-pro-max table-handling: card layout di layar sempit) --}}
            <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:hidden">
                @foreach ($bookings as $b)
                    <li>
                        <a href="{{ $showUrl($b['code']) }}" aria-label="{{ __('bookings.open', ['code' => $b['code']]) }}"
                            class="gg-press flex flex-col gap-2 rounded-lg border border-border bg-surface p-4">
                            <span class="flex items-start justify-between gap-3">
                                <span class="min-w-0">
                                    <span class="flex items-baseline gap-1 font-semibold text-strong"><span class="truncate">{{ $b['participant'] }}</span>@if ($b['extra'])<span class="shrink-0 font-normal text-muted">+{{ $b['extra'] }}</span>@endif</span>
                                    <span class="tabular block text-sm text-muted">{{ $when($b) }}</span>
                                </span>
                                <span class="tabular shrink-0 font-semibold text-strong">{{ Money::format($b['total']) }}</span>
                            </span>
                            <span class="truncate text-sm text-text">{{ implode(', ', $b['courts']) }} · {{ $b['class'] }}</span>
                            <span class="flex flex-wrap items-center gap-2">
                                @if ($b['payment']) <x-ui.status-badge :status="$b['payment']" /> @endif
                                <x-ui.status-badge :status="$b['status']" />
                                <span class="ml-auto font-mono text-xs font-semibold text-muted">{{ $b['code'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- Desktop lebar: tabel; kolom jenis kelas hanya di layar ≥ 2xl --}}
            <x-ui.table :caption="__('bookings.title')" class="hidden xl:block">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('bookings.col.code') }}</th>
                        <th scope="col">{{ __('bookings.col.when') }}</th>
                        <th scope="col">{{ __('bookings.col.court') }}</th>
                        <th scope="col">{{ __('bookings.col.player') }}</th>
                        <th scope="col" class="hidden 2xl:table-cell">{{ __('bookings.col.class') }}</th>
                        <th scope="col">{{ __('bookings.col.session') }}</th>
                        <th scope="col">{{ __('bookings.col.payment') }}</th>
                        <th scope="col" class="gg-num">{{ __('bookings.col.total') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($bookings as $b)
                    <tr class="hover:bg-surface-2">
                        <td><a href="{{ $showUrl($b['code']) }}" class="font-mono font-semibold text-link underline-offset-2 hover:underline">{{ $b['code'] }}</a></td>
                        <td class="tabular whitespace-nowrap">{{ $when($b) }}</td>
                        <td class="whitespace-nowrap">{{ implode(', ', $b['courts']) }}</td>
                        <td><div class="flex max-w-44 items-baseline gap-1"><span class="truncate" title="{{ $b['participant'] }}">{{ $b['participant'] }}</span>@if ($b['extra'])<span class="shrink-0 text-muted">+{{ $b['extra'] }}</span>@endif</div></td>
                        <td class="hidden 2xl:table-cell"><div class="max-w-44 truncate" title="{{ $b['class'] }}">{{ $b['class'] }}</div></td>
                        <td><x-ui.status-badge :status="$b['status']" /></td>
                        <td>@if ($b['payment']) <x-ui.status-badge :status="$b['payment']" /> @else <span class="text-muted" aria-hidden="true">—</span><span class="sr-only">{{ __('bookings.no_payment_status') }}</span> @endif</td>
                        <td class="gg-num">{{ Money::format($b['total']) }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </div>
</x-layouts.app>
