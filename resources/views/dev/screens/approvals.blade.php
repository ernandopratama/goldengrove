@php
    use App\Domain\Booking\Enums\ApprovalStatus;
    use App\Support\Ui\Money;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $isPending = $tab === 'pending';
    $tabParam = $isPending ? [] : ['tab' => $tab];
    $tabUrl = fn (string $t) => route('dev.screens.approvals', array_merge($keep, $t === 'pending' ? [] : ['tab' => $t]));
    $itemUrl = fn (int $id, array $extra = []) => route('dev.screens.approvals', array_merge($keep, $tabParam, ['id' => $id], $extra));
    // Desktop: detail selalu tampil (default item pertama). HP: daftar ATAU detail.
    $current = collect($items)->firstWhere('id', $selectedId ?? $items[0]['id'] ?? null);
@endphp

<x-layouts.app :title="__('approvals.title')" active="approvals" :theme="$theme">
    {{-- Tab status pengajuan. Tab dan filter tidak dianimasikan (DESIGN_SYSTEM §2.6). --}}
    <nav aria-label="{{ __('approvals.tabs.label') }}" class="{{ $selectedId ? 'hidden lg:flex' : 'flex' }} gap-2 overflow-x-auto px-4 pt-4">
        @foreach (['pending', 'approved', 'rejected'] as $t)
            @php $on = $tab === $t; @endphp
            <a href="{{ $tabUrl($t) }}" @if ($on) aria-current="page" @endif
                class="gg-chip shrink-0 {{ $on ? '!border-primary !bg-surface-2 !text-strong shadow-[inset_0_0_0_1px_var(--gg-primary)]' : '' }}">
                {{ __('approvals.tabs.'.$t) }}
                <span class="tabular rounded-sm bg-surface-2 px-1.5 text-xs font-semibold text-strong">{{ $counts[$t] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 gap-4 px-4 py-4 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start">
        {{-- Antrean --}}
        <section aria-labelledby="ap-list" class="{{ $selectedId ? 'hidden lg:flex' : 'flex' }} min-w-0 flex-col gap-3">
            <div>
                <h2 id="ap-list" class="text-lg font-bold">{{ trans_choice('approvals.count_'.$tab, count($items), ['count' => count($items)]) }}</h2>
                <p class="text-sm text-muted">{{ __($isPending ? 'approvals.sorted' : 'approvals.sorted_decided') }}</p>
            </div>
            @forelse ($items as $item)
                @php $active = $current && $current['id'] === $item['id']; @endphp
                <a href="{{ $itemUrl($item['id']) }}" @if ($active) aria-current="true" @endif
                    aria-label="{{ __('approvals.open', ['code' => $item['code'], 'name' => $item['customer']]) }}"
                    class="gg-press flex flex-col gap-1.5 rounded-lg border bg-surface p-4 {{ $active ? 'border-primary shadow-[inset_0_0_0_1px_var(--gg-primary)]' : 'border-border' }}">
                    <span class="flex items-start justify-between gap-3">
                        <span class="min-w-0 truncate font-semibold text-strong">{{ $item['customer'] }}</span>
                        <span class="tabular shrink-0 font-semibold text-strong">{{ Money::format($item['amount']) }}</span>
                    </span>
                    <span class="tabular text-sm text-text">{{ $item['date']->locale($locale)->translatedFormat('D, j M') }} · {{ $item['start'] }}–{{ $item['end'] }} · {{ $item['court'] }}</span>
                    <span class="flex flex-wrap items-center gap-2">
                        @if ($isPending)
                            <x-ui.badge tone="warning" icon="clock">{{ __('approvals.submitted', ['time' => $item['submitted_at']->locale($locale)->diffForHumans()]) }}</x-ui.badge>
                        @else
                            <x-ui.status-badge :status="$item['status']" />
                            <span class="text-sm text-muted">{{ __('approvals.decided', ['time' => $item['decided_at']->locale($locale)->diffForHumans()]) }}</span>
                        @endif
                        @if ($item['conflict']) <x-ui.badge tone="danger" icon="triangle-alert">{{ __('approvals.flags.conflict') }}</x-ui.badge> @endif
                        @if ($item['duplicate']) <x-ui.badge tone="warning" icon="circle-alert">{{ __('approvals.flags.duplicate') }}</x-ui.badge> @endif
                    </span>
                </a>
            @empty
                <div class="rounded-lg border border-border bg-surface">
                    <x-ui.empty-state icon="inbox" :title="__($isPending ? 'approvals.empty_title' : 'approvals.empty_decided_title')">{{ __($isPending ? 'approvals.empty_body' : 'approvals.empty_decided_body') }}</x-ui.empty-state>
                </div>
            @endforelse
            @if ($isPending)
                <p class="flex gap-1.5 text-xs text-muted"><x-ui.icon name="info" class="size-4 shrink-0" />{{ __('approvals.duty_note') }} {{ __('approvals.hold_note') }}</p>
            @endif
        </section>

        {{-- Detail pengajuan --}}
        @if ($current)
            <section aria-labelledby="ap-detail" class="{{ $selectedId ? 'flex' : 'hidden lg:flex' }} min-w-0 flex-col gap-4">
                <a href="{{ route('dev.screens.approvals', array_merge($keep, $tabParam)) }}" class="inline-flex min-h-11 items-center gap-1 self-start text-sm font-semibold text-link lg:hidden">
                    <x-ui.icon name="chevron-left" class="size-4" />{{ __('approvals.back') }}
                </a>

                @if ($taken)
                    <div role="alert" class="flex gap-2 rounded-lg border border-info bg-surface p-4 text-sm text-text">
                        <x-ui.icon name="info" class="size-5 shrink-0 text-info" />{{ __('approvals.detail.taken') }}
                    </div>
                @endif

                <header class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h2 id="ap-detail" class="min-w-0 break-words text-xl font-bold">{{ $current['customer'] }}</h2>
                    <x-ui.status-badge :status="$current['status'] ?? ApprovalStatus::PendingApproval" />
                </header>

                @if ($current['conflict'])
                    <div role="alert" class="flex gap-2 rounded-lg border border-danger bg-surface p-4 text-sm">
                        <x-ui.icon name="triangle-alert" class="size-5 shrink-0 text-danger" />
                        <p><span class="font-semibold text-danger">{{ __('approvals.flags.conflict') }}.</span> {{ __('approvals.flags.conflict_body') }}</p>
                    </div>
                @endif
                @if ($current['duplicate'])
                    <div class="flex gap-2 rounded-lg bg-warning-bg p-4 text-sm text-warning-text">
                        <x-ui.icon name="circle-alert" class="size-5 shrink-0" />
                        <p><span class="font-semibold">{{ __('approvals.flags.duplicate') }}.</span> {{ __('approvals.flags.duplicate_body') }}</p>
                    </div>
                @endif

                <div class="grid gap-4 md:grid-cols-[minmax(0,18rem)_1fr]">
                    {{-- Pratinjau bukti bayar (DESIGN_SYSTEM §3 Antrean approval) --}}
                    <figure class="flex flex-col gap-2">
                        <figcaption class="flex items-center justify-between gap-2 text-sm">
                            <span class="font-semibold text-strong">{{ __('approvals.detail.proof') }}</span>
                            <span class="text-muted">{{ __('approvals.detail.proof_file', ['type' => strtoupper($current['file'] === 'pdf' ? 'pdf' : 'jpg'), 'size' => $current['size']]) }}</span>
                        </figcaption>
                        <a href="{{ asset('images/demo/bukti-contoh.svg') }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-border bg-surface-2">
                            <img src="{{ asset('images/demo/bukti-contoh.svg') }}" alt="{{ __('approvals.detail.proof') }} {{ $current['code'] }}" width="360" height="560" class="mx-auto h-auto max-h-96 w-auto">
                        </a>
                        <a href="{{ asset('images/demo/bukti-contoh.svg') }}" target="_blank" rel="noopener" class="text-sm font-semibold text-link underline underline-offset-2">{{ __('approvals.detail.proof_open') }}</a>
                        <p class="text-xs text-muted">{{ __('approvals.detail.proof_note') }}</p>
                    </figure>

                    <div class="flex min-w-0 flex-col gap-4">
                        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-lg border border-border bg-surface p-4 text-sm">
                            <dt class="text-muted">{{ __('approvals.detail.code') }}</dt>
                            <dd class="font-mono font-semibold text-strong">{{ $current['code'] }}</dd>
                            <dt class="text-muted">{{ __('approvals.detail.customer') }}</dt>
                            <dd class="min-w-0 break-words">{{ $current['customer'] }}</dd>
                            <dt class="text-muted">{{ __('approvals.detail.slot') }}</dt>
                            <dd class="tabular">{{ $current['date']->locale($locale)->translatedFormat('l, j F Y') }} · {{ $current['start'] }}–{{ $current['end'] }} · {{ $current['court'] }}</dd>
                            <dt class="text-muted">{{ __('approvals.detail.service') }}</dt>
                            <dd>{{ __('approvals.service.'.$current['service']) }}</dd>
                            <dt class="text-muted">{{ __('approvals.detail.amount') }}</dt>
                            <dd class="tabular font-semibold text-strong">{{ Money::format($current['amount']) }}</dd>
                            <dt class="text-muted">{{ __('approvals.detail.submitted_at') }}</dt>
                            <dd class="tabular">{{ $current['submitted_at']->locale($locale)->translatedFormat('j M Y, H.i') }}</dd>
                            @unless ($isPending)
                                <dt class="text-muted">{{ __('approvals.detail.decided_at') }}</dt>
                                <dd class="tabular">{{ $current['decided_at']->locale($locale)->translatedFormat('j M Y, H.i') }}</dd>
                                @if ($current['reason'])
                                    <dt class="text-muted">{{ __('approvals.detail.reason') }}</dt>
                                    <dd class="min-w-0 break-words">{{ $current['reason'] }}</dd>
                                @endif
                            @endunless
                        </dl>
                        <p class="text-xs text-muted">{{ __('bookings.invoice.sample_note') }}</p>

                        @unless ($isPending)
                            <p class="flex gap-2 rounded-lg border border-border bg-surface p-4 text-sm text-text">
                                <x-ui.icon name="info" class="size-5 shrink-0 text-info" />{{ __('approvals.detail.decided_note') }}
                            </p>
                        @endunless

                        {{-- Approve dan Tolak dipisah jauh agar tidak salah tekan; Tolak selalu lewat konfirmasi (DESIGN_SYSTEM §3) --}}
                        @if ($isPending)
                        <div class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                            <x-ui.button size="lg" icon="check" :disabled="$current['conflict']" :data-toast="__('approvals.detail.approved_prototype')" data-toast-tone="info">{{ __('approvals.detail.approve') }}</x-ui.button>
                            @if ($current['conflict'])
                                <p class="text-sm text-danger">{{ __('approvals.detail.approve_blocked') }}</p>
                            @endif
                            <hr class="my-2 border-border">
                            <x-ui.button variant="danger" icon="circle-x" data-dialog-open="reject-dialog" class="self-start">{{ __('approvals.detail.reject') }}</x-ui.button>
                        </div>
                        @endif
                        @if ($isPending && ! $taken)
                            <a href="{{ $itemUrl($current['id'], ['demo' => 'taken']) }}" class="text-sm font-semibold text-link underline underline-offset-2">{{ __('approvals.detail.demo_taken') }}</a>
                        @endif
                    </div>
                </div>
            </section>

            @if ($isPending)
            <x-ui.dialog id="reject-dialog" :title="__('approvals.detail.reject_title', ['code' => $current['code']])">
                <div class="flex flex-col gap-4">
                    <p class="text-sm text-text">{{ __('approvals.detail.reject_body') }}</p>
                    <x-ui.field :label="__('approvals.detail.reason')" for="reject-reason" :hint="__('approvals.detail.reason_hint')" required>
                        <x-ui.textarea id="reject-reason" hint rows="3" required />
                    </x-ui.field>
                </div>
                <x-slot:footer>
                    <x-ui.button variant="secondary" data-dialog-close autofocus>{{ __('approvals.detail.keep') }}</x-ui.button>
                    <x-ui.button variant="danger" icon="circle-x" data-dialog-close :data-toast="__('approvals.detail.rejected_prototype')" data-toast-tone="info">{{ __('approvals.detail.reject_confirm') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.dialog>
            @endif
        @endif
    </div>
</x-layouts.app>
