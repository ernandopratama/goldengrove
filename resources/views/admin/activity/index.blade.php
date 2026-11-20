<x-layouts.base :title="__('activity.title')">
    <main class="mx-auto w-full max-w-4xl px-4 py-6">
        <h1 class="mb-4 font-display text-2xl font-bold text-strong">{{ __('activity.title') }}</h1>

        <form method="GET" action="{{ route('admin.activity.index') }}" class="mb-6 grid gap-3 rounded-lg border border-border bg-surface p-4 sm:grid-cols-2">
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
            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button type="submit">{{ __('activity.filter') }}</x-ui.button>
                <x-ui.button :href="route('admin.activity.index')" variant="secondary">{{ __('activity.reset') }}</x-ui.button>
            </div>
        </form>

        <ul class="flex flex-col gap-3">
            @forelse ($logs as $log)
                <li class="rounded-lg border border-border bg-surface p-4">
                    <p class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <code class="font-semibold text-strong">{{ $log->action }}</code>
                        <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-sm text-muted">{{ $log->created_at->format('d-m-Y H:i:s') }}</time>
                    </p>
                    <p class="text-sm text-muted">
                        {{ $log->user?->name ?? __('activity.system') }}
                        @if ($log->subject_type) · {{ class_basename($log->subject_type) }} #{{ $log->subject_id }} @endif
                        @if ($log->ip) · {{ $log->ip }} @endif
                    </p>
                    @if ($log->changes)
                        <details class="mt-2">
                            <summary class="min-h-11 cursor-pointer py-2 text-sm font-semibold text-strong">{{ __('activity.details') }}</summary>
                            <pre class="overflow-x-auto rounded-md bg-surface-2 p-3 text-xs">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        </details>
                    @endif
                </li>
            @empty
                <li class="rounded-lg border border-border bg-surface p-4 text-muted">{{ __('activity.empty') }}</li>
            @endforelse
        </ul>

        <div class="mt-4">{{ $logs->links() }}</div>
        <p class="mt-6"><a href="{{ route('app.home') }}" class="text-sm text-muted underline">{{ __('activity.back') }}</a></p>
    </main>
</x-layouts.base>
