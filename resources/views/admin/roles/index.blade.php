<x-layouts.base :title="__('roles.title')">
    <main class="mx-auto w-full max-w-3xl px-4 py-6">
        <div class="mb-4 flex items-center gap-3">
            <h1 class="min-w-0 flex-1 font-display text-2xl font-bold text-strong">{{ __('roles.title') }}</h1>
            <x-ui.button :href="route('admin.roles.create')" icon="plus">{{ __('roles.create') }}</x-ui.button>
        </div>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('roles.flash.'.session('status')) }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mb-4 rounded-md border border-danger bg-surface p-3 text-sm text-danger">{{ __('roles.flash.'.session('error')) }}</p>
        @endif

        <ul class="flex flex-col gap-3">
            @foreach ($roles as $role)
                <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface p-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-strong">{{ $role->label }}</p>
                        <p class="text-sm text-muted">
                            <code>{{ $role->name }}</code> · {{ __('roles.counts', ['permissions' => $role->permissions_count, 'users' => $role->users_count]) }}
                            @if ($role->is_system) · {{ __('roles.system') }} @endif
                        </p>
                    </div>
                    <x-ui.button :href="route('admin.roles.edit', $role)" variant="secondary">{{ __('roles.edit') }}</x-ui.button>
                    @unless ($role->is_system || $role->users_count)
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="danger" onclick="return confirm(@js(__('roles.confirm_delete')))">{{ __('roles.delete') }}</x-ui.button>
                        </form>
                    @endunless
                </li>
            @endforeach
        </ul>

        <p class="mt-6"><a href="{{ route('app.home') }}" class="text-sm text-muted underline">{{ __('roles.back') }}</a></p>
    </main>
</x-layouts.base>
