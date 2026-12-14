@php
    $initials = fn (string $name) => \Illuminate\Support\Str::of($name)->squish()->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('');
@endphp
<x-layouts.admin :title="__('players.title')" active="players">
    <x-slot:subnav><x-app.admin-tabs active="players" /></x-slot:subnav>
    <x-slot:actions>
        <x-ui.button :href="route('admin.players.create')" icon="plus">{{ __('players.add') }}</x-ui.button>
    </x-slot:actions>

    @php $filtered = $q !== '' || collect($filters)->filter()->isNotEmpty(); @endphp
    <div class="flex flex-col gap-4">
        {{-- Ringkasan seluruh pemain, bukan hasil filter. Status keaktifan (D-049) menunggu data sesi. --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <x-ui.kpi-card :label="__('players.kpi.total')" :value="$summary['total']" />
            <x-ui.kpi-card :label="__('players.kpi.with_coach')" :value="$summary['with_coach']" />
            <x-ui.kpi-card :label="__('players.kpi.recent')" :value="$summary['recent']" />
        </div>

        <form method="GET" action="{{ route('admin.players.index') }}" role="search" aria-label="{{ __('players.filter.label') }}"
            class="grid gap-3 rounded-lg border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))]">
            <x-ui.field for="q" :label="__('players.search_button')">
                <x-ui.input id="q" name="q" type="search" :value="$q" :placeholder="__('players.search')" maxlength="60" />
            </x-ui.field>
            <x-ui.field for="f-level" :label="__('players.filter.level')">
                <x-ui.select id="f-level" name="level">
                    <option value="">{{ __('players.filter.all') }}</option>
                    @foreach ($options['levels'] as $o)
                        <option value="{{ $o }}" @selected($filters['level'] === $o)>{{ $o }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field for="f-member" :label="__('players.filter.member')">
                <x-ui.select id="f-member" name="member">
                    <option value="">{{ __('players.filter.all') }}</option>
                    @foreach ($options['members'] as $o)
                        <option value="{{ $o }}" @selected($filters['member'] === $o)>{{ $o }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field for="f-coach" :label="__('players.filter.coach')">
                <x-ui.select id="f-coach" name="coach">
                    <option value="">{{ __('players.filter.all') }}</option>
                    <option value="none" @selected($filters['coach'] === 'none')>{{ __('players.filter.no_coach') }}</option>
                    @foreach ($coaches as $c)
                        <option value="{{ $c->id }}" @selected($filters['coach'] === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <div class="flex gap-3 sm:col-span-2 lg:col-span-4">
                <x-ui.button type="submit">{{ __('players.filter.apply') }}</x-ui.button>
                @if ($filtered)
                    <x-ui.button :href="route('admin.players.index')" variant="secondary">{{ __('players.reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        <p class="text-sm text-muted">{{ __('players.count', ['count' => $players->total()]) }}</p>

        @if ($players->isEmpty())
            <p class="rounded-lg border border-border bg-surface p-4 text-muted">{{ $filtered ? __('players.no_match') : __('ui.empty.title') }}</p>
        @else
            {{-- Desktop: tabel; nomor WA tersamar (SR-20). HP: kartu, tanpa scroll horizontal. --}}
            <x-ui.table :caption="__('players.title')" class="hidden lg:block">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('players.name') }}</th>
                        <th scope="col">{{ __('players.whatsapp') }}</th>
                        <th scope="col">{{ __('players.level') }}</th>
                        <th scope="col">{{ __('players.member_type') }}</th>
                        <th scope="col">{{ __('players.main_coach') }}</th>
                        <th scope="col">{{ __('players.joined_at') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('players.edit') }}</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($players as $p)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 font-display text-sm font-bold text-strong" aria-hidden="true">{{ $initials($p->name) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-strong">{{ $p->name }}</p>
                                    <p class="truncate text-xs text-muted">#{{ $p->id }}@if ($p->nickname) · {{ $p->nickname }}@endif</p>
                                </div>
                            </div>
                        </td>
                        <td class="tabular">{{ $p->whatsapp ? \App\Support\PhoneNumber::mask($p->whatsapp) : '–' }}</td>
                        <td>{{ $p->level ?: '–' }}</td>
                        <td>{{ $p->member_type ?: '–' }}</td>
                        <td>{{ $p->mainCoach?->name ?? '–' }}</td>
                        <td class="tabular">{{ $p->joined_at ? \Illuminate\Support\Carbon::parse($p->joined_at)->format('d-m-Y') : '–' }}</td>
                        <td class="text-right"><x-ui.button :href="route('admin.players.edit', $p)" variant="secondary">{{ __('players.edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>

            <ul class="flex flex-col gap-3 lg:hidden">
                @foreach ($players as $p)
                    <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface p-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 font-display text-sm font-bold text-strong" aria-hidden="true">{{ $initials($p->name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-strong">{{ $p->name }}
                                @if ($p->nickname) <span class="font-normal text-muted">({{ $p->nickname }})</span> @endif
                            </p>
                            <p class="text-sm text-muted">
                                #{{ $p->id }}
                                @if ($p->whatsapp) · {{ \App\Support\PhoneNumber::mask($p->whatsapp) }} @endif
                                @if ($p->level) · {{ $p->level }} @endif
                                @if ($p->member_type) · {{ $p->member_type }} @endif
                            </p>
                        </div>
                        <x-ui.button :href="route('admin.players.edit', $p)" variant="secondary">{{ __('players.edit') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        @endif

        <div>{{ $players->links() }}</div>
    </div>
</x-layouts.admin>
