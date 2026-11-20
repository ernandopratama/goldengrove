@php
    $exists = $user->exists;
    $checked = collect(old('roles', $selected))->map(fn ($id) => (int) $id)->all();
    $active = old('is_active', $exists ? $user->is_active : true);
@endphp
<x-layouts.base :title="$exists ? $user->name : __('users.create')">
    <main class="mx-auto w-full max-w-2xl px-4 py-6">
        <h1 class="mb-4 font-display text-2xl font-bold text-strong">{{ $exists ? __('users.edit_title', ['name' => $user->name]) : __('users.create') }}</h1>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('users.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ $exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
            class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5">
            @csrf
            @if ($exists) @method('PUT') @endif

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

            <fieldset class="flex flex-col">
                <legend class="mb-1 text-sm font-semibold text-strong">{{ __('users.roles') }}</legend>
                @foreach ($roles as $role)
                    <label class="flex min-h-11 items-center gap-3">
                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="size-5 accent-primary" @checked(in_array($role->id, $checked, true))>
                        <span>{{ $role->label }}</span>
                    </label>
                @endforeach
                @error('roles.*')
                    <p role="alert" class="text-sm text-danger">{{ $message }}</p>
                @enderror
            </fieldset>

            <div>
                <label class="flex min-h-11 items-center gap-3">
                    <input type="checkbox" name="is_active" value="1" class="size-5 accent-primary" @checked($active)>
                    <span>{{ __('users.is_active') }}</span>
                </label>
                @error('is_active')
                    <p role="alert" class="flex items-start gap-1.5 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('admin.users.index')" variant="secondary">{{ __('users.back') }}</x-ui.button>
            </div>
        </form>
    </main>
</x-layouts.base>
