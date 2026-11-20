@php
    $exists = $role->exists;
    $locked = $exists && $role->name === 'superadmin';
    $checked = collect(old('permissions', $selected))->map(fn ($id) => (int) $id)->all();
@endphp
<x-layouts.base :title="$exists ? $role->label : __('roles.create')">
    <main class="mx-auto w-full max-w-2xl px-4 py-6">
        <h1 class="mb-4 font-display text-2xl font-bold text-strong">{{ $exists ? __('roles.edit_title', ['label' => $role->label]) : __('roles.create') }}</h1>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('roles.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ $exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
            class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5">
            @csrf
            @if ($exists) @method('PUT') @endif

            @unless ($exists)
                <x-ui.field for="name" :label="__('roles.name')" :hint="__('roles.name_hint')" :error="$errors->first('name')" required>
                    <x-ui.input id="name" name="name" :value="old('name')" :error="$errors->has('name')" :hint="true" maxlength="50" required />
                </x-ui.field>
            @endunless

            <x-ui.field for="label" :label="__('roles.label')" :error="$errors->first('label')" required>
                <x-ui.input id="label" name="label" :value="old('label', $role->label)" :error="$errors->has('label')" maxlength="100" required />
            </x-ui.field>

            <fieldset class="flex flex-col gap-4">
                <legend class="text-sm font-semibold text-strong">{{ __('roles.permissions') }}</legend>
                @if ($locked)
                    <p class="text-sm text-muted">{{ __('roles.superadmin_locked') }}</p>
                @endif
                @forelse ($groups as $group => $permissions)
                    <div>
                        <p class="mb-1 text-sm font-semibold text-muted">{{ $group }}</p>
                        @foreach ($permissions as $permission)
                            <label class="flex min-h-11 items-center gap-3">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                    class="size-5 accent-primary" @checked($locked || in_array($permission->id, $checked, true)) @disabled($locked)>
                                <code class="text-sm">{{ $permission->name }}</code>
                            </label>
                        @endforeach
                    </div>
                @empty
                    <p class="text-sm text-muted">{{ __('roles.no_permissions') }}</p>
                @endforelse
                @error('permissions.*')
                    <p role="alert" class="text-sm text-danger">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('admin.roles.index')" variant="secondary">{{ __('roles.back') }}</x-ui.button>
            </div>
        </form>
    </main>
</x-layouts.base>
