@php
    $keep = \App\Support\Demo\PrototypeQuery::keep();
@endphp

<x-layouts.portal :title="__('portal.auth.login.title')" guest :theme="$theme">
    <div class="flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <h1 class="text-xl font-bold">{{ __('portal.auth.login.title') }}</h1>
            <p class="text-sm text-muted">{{ __('portal.auth.login.intro') }}</p>
        </div>

        {{-- Pesan galat sama untuk akun tak dikenal dan password salah (SR-28); batas percobaan memakai pesan terpisah (SR-29). --}}
        @if ($demo)
            <p id="pl-error" role="alert" class="flex items-start gap-2 rounded-md border border-danger bg-surface p-3 text-sm text-danger">
                <x-ui.icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />{{ $demo === 'throttle' ? __('auth.throttle', ['seconds' => 42]) : __('portal.auth.failed') }}
            </p>
        @endif

        <form class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-4" novalidate onsubmit="return false">
            <x-ui.field :label="__('portal.auth.identifier')" for="pl-id" required>
                <x-ui.input id="pl-id" name="identifier" autocomplete="username" autocapitalize="none" spellcheck="false" :aria-invalid="$demo ? 'true' : null" :aria-describedby="$demo ? 'pl-error' : null" required />
            </x-ui.field>
            <x-ui.field :label="__('portal.auth.password')" for="pl-password" required>
                <x-ui.input id="pl-password" name="password" type="password" autocomplete="current-password" required />
            </x-ui.field>
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input type="checkbox" class="size-5 accent-primary" data-password-toggle="pl-password">
                <span>{{ __('portal.auth.show_password') }}</span>
            </label>
            <x-ui.button type="submit" size="lg" class="w-full" :data-toast="__('portal.auth.login.submitted_prototype')" data-toast-tone="info">{{ __('portal.auth.login.submit') }}</x-ui.button>
        </form>

        <p class="text-sm text-text">
            {{ __('portal.auth.login.no_account') }}
            <a href="{{ route('dev.screens.portal.register', $keep) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.auth.register.title') }}</a>
        </p>

        <x-ui.prototype-note>{{ __('portal.auth.identifier_note') }}</x-ui.prototype-note>
        <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
            @unless ($demo === 'error')
                <a href="{{ route('dev.screens.portal.login', $keep + ['demo' => 'error']) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.auth.demo_error') }}</a>
            @endunless
            @unless ($demo === 'throttle')
                <a href="{{ route('dev.screens.portal.login', $keep + ['demo' => 'throttle']) }}" class="font-semibold text-link underline underline-offset-2">{{ __('portal.auth.demo_throttle') }}</a>
            @endunless
        </p>
    </div>
</x-layouts.portal>
