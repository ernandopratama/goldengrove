<x-layouts.base :title="__('settings.title')">
    <main class="mx-auto w-full max-w-2xl px-4 py-6">
        <h1 class="mb-4 font-display text-2xl font-bold text-strong">{{ __('settings.title') }}</h1>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('settings.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            @foreach ($groups as $group => $defs)
                <fieldset class="flex flex-col gap-4 rounded-lg border border-border bg-surface p-5">
                    <legend class="px-1 text-sm font-semibold text-muted">{{ __('settings.groups.'.$group) }}</legend>
                    @foreach ($defs as $key => $d)
                        @php
                            $n = str_replace('.', '_', $key);
                            $value = old($n, $values[$key]);
                            $hintKey = 'settings.hints.'.$n;
                            $hint = \Illuminate\Support\Facades\Lang::has($hintKey) ? __($hintKey) : null;
                        @endphp
                        <x-ui.field :for="$n" :label="__('settings.fields.'.$n)" :hint="$hint" :error="$errors->first($n)" :required="$d['required'] ?? false">
                            @if ($d['type'] === 'text')
                                <x-ui.textarea :id="$n" :name="$n" :error="$errors->has($n)" :hint="(bool) $hint" maxlength="{{ $d['max'] }}">{{ $value }}</x-ui.textarea>
                            @elseif ($d['type'] === 'time')
                                <x-ui.input :id="$n" :name="$n" type="time" :value="$value" :error="$errors->has($n)" :hint="(bool) $hint" required />
                            @elseif ($d['type'] === 'integer')
                                <x-ui.input :id="$n" :name="$n" type="number" inputmode="numeric" :value="$value" :error="$errors->has($n)" :hint="(bool) $hint"
                                    min="{{ $d['min'] }}" max="{{ $d['max'] }}" />
                            @else
                                <x-ui.input :id="$n" :name="$n" :value="$value" :error="$errors->has($n)" :hint="(bool) $hint"
                                    maxlength="{{ $d['max'] }}" :required="$d['required'] ?? false" />
                            @endif
                        </x-ui.field>
                    @endforeach
                </fieldset>
            @endforeach

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('app.home')" variant="secondary">{{ __('settings.back') }}</x-ui.button>
            </div>
        </form>
    </main>
</x-layouts.base>
