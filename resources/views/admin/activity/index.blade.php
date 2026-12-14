@php
    $hasFilter = collect($filters ?? [])->filter()->isNotEmpty();
@endphp
<x-layouts.admin :title="__('activity.title')" active="activity">
    <x-slot:subnav><x-app.admin-tabs active="activity" /></x-slot:subnav>
    <div class="flex flex-col gap-6">
        <form method="GET" action="{{ route('admin.activity.index') }}" class="grid gap-3 rounded-lg border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.field for="action" :label="__('activity.action')">
                <x-ui.select id="action" name="action">
                    <option value="">{{ __('activity.all') }}</option>
                    @foreach ($actions as $a)
                        <option value="{{ $a }}" @selected(($filters['action'] ?? null) === $a)>{{ $a }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field for="user_id" :label="__('activity.user')">
                <x-ui.select id="user_id" name="user_id">
                    <option value="">{{ __('activity.all') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) ($filters['user_id'] ?? 0) === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field for="from" :label="__('activity.from')" :error="$errors->first('from')">
                <x-ui.input id="from" name="from" type="date" :value="$filters['from'] ?? ''" />
            </x-ui.field>
            <x-ui.field for="to" :label="__('activity.to')" :error="$errors->first('to')">
                <x-ui.input id="to" name="to" type="date" :value="$filters['to'] ?? ''" :error="$errors->has('to')" />
            </x-ui.field>
            <div class="flex gap-3 sm:col-span-2 lg:col-span-4">
                <x-ui.button type="submit">{{ __('activity.filter') }}</x-ui.button>
                @if ($hasFilter)
                    <x-ui.button :href="route('admin.activity.index')" variant="secondary">{{ __('activity.reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        <p class="text-sm text-muted">{{ __('activity.count', ['count' => $logs->total()]) }}</p>

        {{-- Hanya baca (SR-19). Perubahan berpasangan lama → baru tampil sebagai tabel; bentuk lain tetap JSON. --}}
        <ol class="flex flex-col gap-3">
            @forelse ($logs as $log)
                @php
                    $changes = is_array($log->changes) ? $log->changes : null;
                    // Master data menyimpan pasangan di kunci 'changes'; pemain menyimpannya di akar.
                    $rows = is_array($changes['changes'] ?? null) ? $changes['changes'] : $changes;
                    $isPair = fn ($v) => is_array($v) && array_key_exists('from', $v) && array_key_exists('to', $v);
                    $fmt = fn ($v) => $v === null ? '–' : (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                @endphp
                <li class="rounded-lg border border-border bg-surface p-4">
                    <p class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <code class="font-semibold text-strong">{{ $log->action }}</code>
                        <time datetime="{{ $log->created_at->toIso8601String() }}" class="tabular text-sm text-muted">{{ $log->created_at->format('d-m-Y H:i:s') }}</time>
                    </p>
                    <p class="text-sm text-muted">
                        {{ $log->user?->name ?? __('activity.system') }}
                        @if ($log->subject_type) · {{ class_basename($log->subject_type) }} #{{ $log->subject_id }} @endif
                        @if ($log->ip) · {{ $log->ip }} @endif
                    </p>
                    @if ($changes)
                        <details class="mt-2">
                            <summary class="min-h-11 cursor-pointer py-2 text-sm font-semibold text-strong">{{ __('activity.details') }}</summary>
                            @if ($rows && collect($rows)->every($isPair))
                                <x-ui.table :caption="__('activity.details')" class="mt-1">
                                    <x-slot:head>
                                        <tr>
                                            <th scope="col">{{ __('activity.field') }}</th>
                                            <th scope="col">{{ __('activity.old') }}</th>
                                            <th scope="col">{{ __('activity.new') }}</th>
                                        </tr>
                                    </x-slot:head>
                                    @foreach ($rows as $field => $pair)
                                        <tr>
                                            <th scope="row" class="text-left font-mono text-xs font-semibold">{{ $field }}</th>
                                            <td class="break-words text-danger line-through">{{ $fmt($pair['from']) }}</td>
                                            <td class="break-words font-semibold text-success">{{ $fmt($pair['to']) }}</td>
                                        </tr>
                                    @endforeach
                                </x-ui.table>
                            @else
                                <pre class="overflow-x-auto rounded-md bg-surface-2 p-3 text-xs">{{ json_encode($changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            @endif
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-lg border border-border bg-surface p-4 text-muted">{{ __('activity.empty') }}</li>
            @endforelse
        </ol>

        <div>{{ $logs->links() }}</div>
    </div>
</x-layouts.admin>
