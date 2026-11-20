<x-layouts.base :title="__('auth.login.title')">
    <main class="mx-auto flex min-h-dvh w-full max-w-sm flex-col justify-center gap-6 px-4 py-8">
        <p class="text-center font-display text-lg font-extrabold uppercase tracking-wide text-strong">
            Golden Grove <span class="font-script text-2xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
        </p>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5">
            @csrf
            <h1 class="font-display text-xl font-bold text-strong">{{ __('auth.login.heading') }}</h1>

            <x-ui.field for="email" :label="__('auth.login.email')" :error="$errors->first('email')" required>
                <x-ui.input id="email" name="email" type="email" :value="old('email')" :error="$errors->has('email')"
                    autocomplete="username" autofocus required />
            </x-ui.field>

            <x-ui.field for="password" :label="__('auth.login.password')" :error="$errors->first('password')" required>
                <x-ui.input id="password" name="password" type="password" :error="$errors->has('password')"
                    autocomplete="current-password" required />
            </x-ui.field>

            <x-ui.button type="submit" size="lg">{{ __('auth.login.submit') }}</x-ui.button>
        </form>

        <div class="flex justify-center gap-2">
            <x-ui.lang-switch />
            <x-ui.theme-toggle />
        </div>
    </main>
</x-layouts.base>
