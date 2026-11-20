<x-layouts.base :title="__('auth.home.title')">
    <main class="mx-auto flex min-h-dvh w-full max-w-lg flex-col justify-center gap-4 px-4 py-8">
        <h1 class="font-display text-2xl font-bold text-strong">{{ __('auth.home.greeting', ['name' => auth()->user()->name]) }}</h1>
        <p class="text-muted">{{ __('auth.home.body') }}</p>
        @can('user.manage')
            <x-ui.button :href="route('admin.users.index')" variant="secondary">{{ __('users.title') }}</x-ui.button>
        @endcan
        @can('master.manage')
            <x-ui.button :href="route('admin.master.index', 'courts')" variant="secondary">{{ __('master.menu') }}</x-ui.button>
        @endcan
        @can('settings.manage')
            <x-ui.button :href="route('admin.settings.edit')" variant="secondary">{{ __('settings.menu') }}</x-ui.button>
        @endcan
        @can('activity-log.view')
            <x-ui.button :href="route('admin.activity.index')" variant="secondary">{{ __('activity.menu') }}</x-ui.button>
        @endcan
        @can('role.manage')
            <x-ui.button :href="route('admin.roles.index')" variant="secondary">{{ __('roles.title') }}</x-ui.button>
        @endcan
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="log-out">{{ __('auth.logout') }}</x-ui.button>
        </form>
    </main>
</x-layouts.base>
