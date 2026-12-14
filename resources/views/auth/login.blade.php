<x-layouts.base :title="__('auth.login.title')">
    <main class="grid min-h-dvh lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        {{-- Panel merek (hanya desktop): foto dekoratif milik Golden Grove di bawah lapisan gelap agar teks putih terbaca di dua tema. --}}
        <section class="relative isolate hidden overflow-hidden bg-brand-deep text-on-brand-deep lg:flex lg:flex-col lg:justify-between lg:p-12">
            <img src="{{ asset('images/hero-court.jpg') }}" alt="" width="640" height="360" decoding="async"
                class="pointer-events-none absolute inset-0 -z-20 size-full object-cover object-[50%_65%]">
            <span class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-b from-brand-deep via-brand-deep/90 via-45% to-brand-deep/35" aria-hidden="true"></span>
            <p class="font-display text-2xl font-extrabold uppercase tracking-wide">
                Golden Grove <span class="font-script text-4xl normal-case tracking-normal text-gold">{{ __('ui.brand_tagline') }}</span>
            </p>
        </section>

        <section class="flex flex-col justify-center gap-6 px-4 py-8 sm:px-8 lg:px-16">
            <div class="mx-auto flex w-full max-w-sm flex-col gap-6">
                <p class="text-center font-display text-lg font-extrabold uppercase tracking-wide text-strong lg:hidden">
                    Golden Grove <span class="font-script text-2xl normal-case tracking-normal text-accent">{{ __('ui.brand_tagline') }}</span>
                </p>

                <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5 lg:border-0 lg:bg-transparent lg:p-0">
                    @csrf
                    <div>
                        <h1 class="font-display text-2xl font-bold text-strong">{{ __('auth.login.heading') }}</h1>
                        <p class="mt-1 text-sm text-muted">{{ __('auth.login.staff_only') }}</p>
                    </div>

                    {{-- Pesan galat generik sama untuk email tak dikenal, password salah, dan akun nonaktif (SR-03). --}}
                    @if ($errors->has('email'))
                        <p id="email-error" role="alert" class="flex items-start gap-2 rounded-md border border-danger bg-surface p-3 text-sm text-danger">
                            <x-ui.icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />{{ $errors->first('email') }}
                        </p>
                    @endif

                    <x-ui.field for="email" :label="__('auth.login.email')" required>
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
            </div>
        </section>
    </main>
</x-layouts.base>
