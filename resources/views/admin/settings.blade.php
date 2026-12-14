<x-layouts.admin :title="__('settings.title')" active="settings">
    <x-slot:subnav><x-app.admin-tabs active="settings" /></x-slot:subnav>

    <div class="mx-auto w-full max-w-3xl">

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('settings.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            @foreach ($groups as $group => $defs)
                <fieldset class="grid gap-4 rounded-lg border border-border bg-surface p-5 sm:grid-cols-2">
                    <legend class="px-1 font-display text-lg font-bold text-strong">{{ __('settings.groups.'.$group) }}</legend>
                    @foreach ($defs as $key => $d)
                        @php
                            $n = str_replace('.', '_', $key);
                            $value = old($n, $values[$key]);
                            $hintKey = 'settings.hints.'.$n;
                            $hint = \Illuminate\Support\Facades\Lang::has($hintKey) ? __($hintKey) : null;
                            // Teks panjang memakai satu baris penuh; isian pendek berdampingan di layar lebar.
                            $wide = $d['type'] === 'text' || $d['type'] === 'string';
                        @endphp
                        <x-ui.field :for="$n" :label="__('settings.fields.'.$n)" :hint="$hint" :error="$errors->first($n)" :required="$d['required'] ?? false" class="{{ $wide ? 'sm:col-span-2' : '' }}">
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

            {{-- Bilah simpan menempel (halaman panjang): di atas bottom nav di HP, di dasar layar di desktop. --}}
            <div class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-(--gg-z-sticky) -mx-4 flex gap-3 border-t border-border bg-surface/95 px-4 py-3 backdrop-blur lg:bottom-0 lg:mx-0 lg:rounded-lg lg:border">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('app.home')" variant="secondary">{{ __('settings.back') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
