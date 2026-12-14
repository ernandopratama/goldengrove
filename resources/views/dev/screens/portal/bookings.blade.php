@php
    use App\Domain\Booking\Enums\ApprovalStatus;

    $locale = app()->getLocale();
    $keep = \App\Support\Demo\PrototypeQuery::keep();
@endphp

<x-layouts.portal :title="__('portal.my.title')" active="bookings" :theme="$theme">
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-bold">{{ __('portal.my.title') }}</h1>
            <x-ui.button icon="plus" :href="route('dev.screens.portal.slots', $keep)">{{ __('portal.my.new') }}</x-ui.button>
        </div>

        @php
            // Pengelompokan tampilan saja: mendatang = menunggu atau disetujui dengan tanggal hari ini ke depan; sisanya riwayat.
            $today = now()->startOfDay();
            $upcoming = collect($bookings)->filter(fn ($b) => in_array($b['status'], [ApprovalStatus::PendingApproval, ApprovalStatus::Approved], true) && $b['date']->greaterThanOrEqualTo($today))->sortBy('date')->values();
            $history = collect($bookings)->reject(fn ($b) => $upcoming->contains('code', $b['code']))->sortByDesc('date')->values();
            $groups = [['key' => 'upcoming', 'rows' => $upcoming], ['key' => 'history', 'rows' => $history]];
        @endphp

        @if ($bookings === [])
            <div class="rounded-lg border border-border bg-surface">
                <x-ui.empty-state icon="calendar" :title="__('portal.my.empty_title')">{{ __('portal.my.empty_body') }}</x-ui.empty-state>
            </div>
        @else
            <x-ui.prototype-note>{{ __('portal.my.approved_limit') }}</x-ui.prototype-note>
            @foreach ($groups as $g)
                <section aria-labelledby="grp-{{ $g['key'] }}" class="flex flex-col gap-3">
                    <h2 id="grp-{{ $g['key'] }}" class="text-sm font-semibold text-muted">{{ __('portal.my.group_'.$g['key']) }} <span class="tabular font-normal">({{ $g['rows']->count() }})</span></h2>
                    @if ($g['rows']->isEmpty())
                        <p class="rounded-lg border border-dashed border-border p-4 text-sm text-muted">{{ __('portal.my.none_'.$g['key']) }}</p>
                    @else
                        <div class="grid gap-4 md:grid-cols-2 md:items-start">
                            @foreach ($g['rows'] as $b)
            <article aria-labelledby="pb-{{ $b['code'] }}" class="flex flex-col gap-3 rounded-lg border border-border bg-surface p-4">
                <header class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                    <div class="min-w-0">
                        <h3 id="pb-{{ $b['code'] }}" class="tabular font-semibold text-strong">
                            {{ $b['date']->locale($locale)->translatedFormat('D, j M Y') }} · {{ $b['start'] }}–{{ $b['end'] }}
                        </h2>
                        <p class="text-sm text-muted">{{ $b['court'] }} · {{ __('approvals.service.'.$b['service']) }} · <span class="font-mono">{{ $b['code'] }}</span></p>
                    </div>
                    <x-ui.status-badge :status="$b['status']" />
                </header>

                @switch ($b['status'])
                    @case (ApprovalStatus::PendingApproval)
                        <p class="text-sm text-text">{{ __('portal.my.pending_note') }}</p>
                        <p class="text-xs text-muted">{{ __('portal.my.submitted', ['time' => $b['submitted']->locale($locale)->diffForHumans()]) }}</p>
                        @break
                    @case (ApprovalStatus::Approved)
                        @if ($b['can_change'])
                            <p class="text-sm text-text">{{ __('portal.my.approved_note', ['date' => $b['deadline']->locale($locale)->translatedFormat('l, j F')]) }}</p>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button variant="secondary" icon="refresh-cw" :href="route('dev.screens.portal.reschedule', array_merge($keep, ['code' => $b['code']]))">{{ __('portal.my.reschedule') }}</x-ui.button>
                                <x-ui.button variant="danger" icon="circle-x" data-dialog-open="cancel-{{ $b['code'] }}">{{ __('portal.my.cancel') }}</x-ui.button>
                            </div>
                            <x-ui.dialog id="cancel-{{ $b['code'] }}" :title="__('portal.my.cancel_title', ['code' => $b['code']])">
                                <x-ui.prototype-note>{{ __('portal.my.cancel_body') }}</x-ui.prototype-note>
                                <x-slot:footer>
                                    <x-ui.button variant="secondary" data-dialog-close autofocus>{{ __('portal.my.cancel_keep') }}</x-ui.button>
                                    <x-ui.button variant="danger" icon="circle-x" data-dialog-close :data-toast="__('portal.my.cancelled_prototype')" data-toast-tone="info">{{ __('portal.my.cancel_confirm') }}</x-ui.button>
                                </x-slot:footer>
                            </x-ui.dialog>
                        @else
                            <p class="flex items-start gap-1.5 text-sm text-muted"><x-ui.icon name="lock" class="mt-0.5 size-4" />{{ __('portal.my.deadline_passed') }}</p>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button variant="secondary" icon="file-text" :href="route('dev.screens.portal.ticket', array_merge($keep, ['code' => $b['code']]))">{{ __('portal.my.ticket') }}</x-ui.button>
                            <x-ui.button variant="secondary" icon="receipt" :href="route('dev.screens.portal.invoice', array_merge($keep, ['code' => $b['code']]))">{{ __('portal.my.invoice') }}</x-ui.button>
                        </div>
                        <p class="text-xs text-muted">{{ __('portal.my.invoice_note') }}</p>
                        @break
                    @case (ApprovalStatus::Rejected)
                        <p class="rounded-md bg-surface-2 p-3 text-sm text-text"><span class="font-semibold text-strong">{{ __('portal.my.rejected_reason') }}</span> {{ $b['reason'] }}</p>
                        <x-ui.prototype-note>{{ __('portal.my.rejected_next') }}</x-ui.prototype-note>
                        @break
                    @case (ApprovalStatus::Expired)
                        <p class="text-sm text-muted">{{ __('portal.my.expired_note') }}</p>
                        @break
                    @default
                        <p class="text-sm text-muted">{{ __('portal.my.cancelled_note') }}</p>
                @endswitch
            </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        @endif
    </div>
</x-layouts.portal>
