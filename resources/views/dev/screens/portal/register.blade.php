@php
    $keep = \App\Support\Demo\PrototypeQuery::keep();
    $invalid = $demo === 'invalid';
@endphp

<x-layouts.portal :title="__('portal.auth.register.title')" guest :theme="$theme">
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <h1 class="text-xl font-bold">{{ __('portal.auth.register.title') }}</h1>
            <p class="text-sm text-muted">{{ __('portal.auth.register.intro') }}</p>
        </div>

        <form class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-4" novalidate onsubmit="return false">
            <x-ui.field :label="__('portal.auth.name')" for="pr-name" :error="$invalid ? __('portal.auth.register.name_required') : null" required>
                <x-ui.input id="pr-name" name="name" autocomplete="name" maxlength="120" :error="$invalid" required />
            </x-ui.field>
            <x-ui.field :label="__('portal.auth.whatsapp')" for="pr-wa" :hint="__('master.phone_hint')" :error="$invalid ? __('master.invalid_phone') : null" required>
                <x-ui.input id="pr-wa" name="whatsapp" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" value="{{ $invalid ? '0812' : '' }}" :error="$invalid" :hint="! $invalid" required />
            </x-ui.field>
            <x-ui.field :label="__('portal.auth.password')" for="pr-password" :hint="__('portal.auth.register.password_hint')" :error="$invalid ? __('portal.auth.register.password_short') : null" required>
                <x-ui.input id="pr-password" name="password" type="password" autocomplete="new-password" minlength="8" :error="$invalid" :hint="! $invalid" required />
            </x-ui.field>
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input type="checkbox" class="size-5 accent-primary" data-password-toggle="pr-password">
                <span>{{ __('portal.auth.show_password') }}</span>
            </label>
            <x-ui.button type="submit" size="lg" class="w-full" :data-toast="__('portal.auth.register.submitted_prototype')" data-toast-tone="info">{{ __('portal.auth.register.submit') }}</x-ui.button>
        </form>

        <p class="text-sm text-text">
            {{ __('portal.auth.register.have_account') }}
            <a href="{{ route('dev.screens.portal.login', $keep) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.auth.login.title') }}</a>
        </p>

        <p class="flex items-start gap-1.5 text-xs text-muted"><x-ui.icon name="lock" class="mt-px size-3.5 shrink-0" />{{ __('portal.auth.register.data_note') }}</p>
        <x-ui.prototype-note>{{ __('portal.auth.register.pending_note') }}</x-ui.prototype-note>
        @unless ($invalid)
            <a href="{{ route('dev.screens.portal.register', $keep + ['demo' => 'invalid']) }}" class="text-sm font-semibold text-link underline underline-offset-2">{{ __('portal.auth.demo_invalid') }}</a>
        @endunless
    </div>
</x-layouts.portal>
