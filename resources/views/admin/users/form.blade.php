@php
    $exists = $user->exists;
    $checked = collect(old('roles', $selected))->map(fn ($id) => (int) $id)->all();
    $active = old('is_active', $exists ? $user->is_active : true);
@endphp
<x-layouts.admin :title="$exists ? __('users.edit_title', ['name' => $user->name]) : __('users.create')" active="users">
    <x-slot:subnav><x-app.admin-tabs active="users" /></x-slot:subnav>

    <div class="mx-auto w-full max-w-3xl py-2">

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('users.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ $exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
            class="flex flex-col gap-6 rounded-lg border border-border bg-surface p-5">
            @csrf
            @if ($exists) @method('PUT') @endif

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-1 font-display text-lg font-bold text-strong">{{ __('users.form.account') }}</legend>
                <x-ui.field for="name" :label="__('users.name')" :error="$errors->first('name')" required>
                    <x-ui.input id="name" name="name" :value="old('name', $user->name)" :error="$errors->has('name')" maxlength="120" required />
                </x-ui.field>
                <x-ui.field for="email" :label="__('users.email')" :error="$errors->first('email')" required>
                    <x-ui.input id="email" name="email" type="email" :value="old('email', $user->email)" :error="$errors->has('email')" maxlength="190" required />
                </x-ui.field>
                <x-ui.field for="phone" :label="__('users.phone')" :hint="__('users.phone_hint')" :error="$errors->first('phone')">
                    <x-ui.input id="phone" name="phone" inputmode="numeric" :value="old('phone', $user->phone)" :error="$errors->has('phone')" :hint="true" maxlength="20" />
                </x-ui.field>
                <x-ui.field for="password" :label="__('users.password')" :hint="$exists ? __('users.password_keep') : null" :error="$errors->first('password')" :required="! $exists">
                    <x-ui.input id="password" name="password" type="password" autocomplete="new-password" :error="$errors->has('password')" :hint="$exists" :required="! $exists" />
                </x-ui.field>
            </fieldset>

            <fieldset class="flex flex-col gap-3 border-t border-border pt-4">
                <legend class="mb-1 font-display text-lg font-bold text-strong">{{ __('users.form.access') }}</legend>
                <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('users.roles') }}">
                    @foreach ($roles as $role)
                        <x-ui.chip name="roles[]" value="{{ $role->id }}" :checked="in_array($role->id, $checked, true)">{{ $role->label }}</x-ui.chip>
                    @endforeach
                </div>
                @error('roles.*')
                    <p role="alert" class="text-sm text-danger">{{ $message }}</p>
                @enderror
                <x-ui.switch id="is_active" :label="__('users.is_active')" name="is_active" value="1" :checked="(bool) $active" />
                @error('is_active')
                    <p role="alert" class="flex items-start gap-1.5 text-sm text-danger">{{ $message }}</p>
                @enderror
                <p class="flex gap-2 rounded-md bg-surface-2 p-3 text-sm text-text"><x-ui.icon name="info" class="mt-0.5 size-4 shrink-0 text-info" />{{ __('users.form.never_deleted') }}</p>
            </fieldset>

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('admin.users.index')" variant="secondary">{{ __('users.back') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
