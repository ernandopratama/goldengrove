<x-layouts.admin :title="__('roles.title')" active="roles">
    <x-slot:subnav><x-app.admin-tabs active="roles" /></x-slot:subnav>
    <x-slot:actions>
        <x-ui.button :href="route('admin.roles.matrix')" variant="secondary">{{ __('roles.matrix.link') }}</x-ui.button>
        <x-ui.button :href="route('admin.roles.create')" icon="plus">{{ __('roles.create') }}</x-ui.button>
    </x-slot:actions>

    @if (session('status'))
        <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('roles.flash.'.session('status')) }}</p>
    @endif
    @if (session('error'))
        <p role="alert" class="mb-4 rounded-md border border-danger bg-surface p-3 text-sm text-danger">{{ __('roles.flash.'.session('error')) }}</p>
    @endif

    <ul class="flex max-w-3xl flex-col gap-3">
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
</x-layouts.admin>
