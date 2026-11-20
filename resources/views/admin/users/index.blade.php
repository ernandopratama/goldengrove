<x-layouts.base :title="__('users.title')">
    <main class="mx-auto w-full max-w-3xl px-4 py-6">
        <div class="mb-4 flex items-center gap-3">
            <h1 class="min-w-0 flex-1 font-display text-2xl font-bold text-strong">{{ __('users.title') }}</h1>
            <x-ui.button :href="route('admin.users.create')" icon="plus">{{ __('users.create') }}</x-ui.button>
        </div>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('users.flash.'.session('status')) }}</p>
        @endif

        <ul class="flex flex-col gap-3">
            @foreach ($users as $u)
                <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface p-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-strong">{{ $u->name }}</p>
                        <p class="truncate text-sm text-muted">{{ $u->email }}</p>
                        <p class="mt-1 text-sm text-muted">
                            {{ $u->roles->pluck('label')->join(', ') ?: __('users.no_role') }}
                            · {{ $u->is_active ? __('users.active') : __('users.inactive') }}
                        </p>
                    </div>
                    <x-ui.button :href="route('admin.users.edit', $u)" variant="secondary">{{ __('users.edit') }}</x-ui.button>
                </li>
            @endforeach
        </ul>

        <p class="mt-6"><a href="{{ route('app.home') }}" class="text-sm text-muted underline">{{ __('users.back') }}</a></p>
    </main>
</x-layouts.base>
