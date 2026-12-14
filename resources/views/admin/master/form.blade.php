@php $exists = $item->exists; @endphp
<x-layouts.admin :title="__('master.resources.'.$resource).' · '.($exists ? __('master.edit') : __('master.add'))" active="master">
    <x-slot:subnav><x-app.admin-tabs active="master" /></x-slot:subnav>

    <div class="mx-auto w-full max-w-3xl py-2">

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('master.flash.'.session('status')) }}</p>
        @endif

        <form method="POST" action="{{ $exists ? route('admin.master.update', [$resource, $item->id]) : route('admin.master.store', $resource) }}"
            class="flex flex-col gap-6 rounded-lg border border-border bg-surface p-5">
            @csrf
            @if ($exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
            @foreach (collect($fields)->where('type', '!=', 'checkbox') as $f)
                @php
                    $n = $f['name'];
                    $value = old($n, $item->{$n});
                    $label = __('master.fields.'.$n);
                    $hint = $f['type'] === 'phone' ? __('master.phone_hint') : null;
                @endphp
                    <x-ui.field :for="$n" :label="$label" :hint="$hint" :error="$errors->first($n)" :required="$f['required'] ?? false" class="{{ $f['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
                        @if ($f['type'] === 'select')
                            <x-ui.select :id="$n" :name="$n" :error="$errors->has($n)" required>
                                @foreach ($f['options'] as $opt)
                                    <option value="{{ $opt }}" @selected((string) $value === (string) $opt)>{{ __('master.options.'.$opt) }}</option>
                                @endforeach
                            </x-ui.select>
                        @elseif ($f['type'] === 'relation')
                            <x-ui.select :id="$n" :name="$n" :error="$errors->has($n)" required>
                                <option value=""></option>
                                @foreach ($f['options_from']::orderBy('name')->get(['id', 'name']) as $opt)
                                    <option value="{{ $opt->id }}" @selected((string) $value === (string) $opt->id)>{{ $opt->name }}</option>
                                @endforeach
                            </x-ui.select>
                        @elseif ($f['type'] === 'textarea')
                            <x-ui.textarea :id="$n" :name="$n" :error="$errors->has($n)" maxlength="{{ $f['max'] }}">{{ $value }}</x-ui.textarea>
                        @elseif ($f['type'] === 'number')
                            <x-ui.input :id="$n" :name="$n" type="number" inputmode="numeric" :value="$value" :error="$errors->has($n)"
                                min="{{ $f['min'] }}" max="{{ $f['max'] }}" :required="$f['required'] ?? false" />
                        @elseif ($f['type'] === 'percent')
                            <x-ui.input :id="$n" :name="$n" type="number" inputmode="decimal" step="0.01" min="0" max="100"
                                :value="old($n) ?? \App\Support\Ui\Percent::input($item->{$n})" :error="$errors->has($n)" :required="$f['required'] ?? false" />
                        @elseif ($f['type'] === 'date')
                            <x-ui.input :id="$n" :name="$n" type="date" :value="$value" :error="$errors->has($n)" :required="$f['required'] ?? false" />
                        @elseif ($f['type'] === 'time')
                            <x-ui.input :id="$n" :name="$n" type="time" :value="$value ? substr($value, 0, 5) : ''" :error="$errors->has($n)" />
                        @elseif ($f['type'] === 'color')
                            <x-ui.input :id="$n" :name="$n" :value="$value" :error="$errors->has($n)" placeholder="#2F7D4B" maxlength="7" pattern="#[0-9A-Fa-f]{6}" />
                        @else
                            <x-ui.input :id="$n" :name="$n" :value="$value" :error="$errors->has($n)" :hint="(bool) $hint"
                                maxlength="{{ $f['max'] ?? 30 }}" :required="$f['required'] ?? false" />
                        @endif
                    </x-ui.field>
            @endforeach
            </div>

            @php $flags = collect($fields)->where('type', 'checkbox'); @endphp
            @if ($flags->isNotEmpty())
                <fieldset class="flex flex-col gap-1 border-t border-border pt-4">
                    <legend class="mb-1 font-display text-lg font-bold text-strong">{{ __('master.form.flags') }}</legend>
                    @foreach ($flags as $f)
                        <x-ui.switch :id="$f['name']" :label="__('master.fields.'.$f['name'])" :name="$f['name']" value="1" :checked="(bool) old($f['name'], $item->{$f['name']})" />
                    @endforeach
                </fieldset>
            @endif

            @if (collect($fields)->contains('name', 'is_active'))
                <p class="flex gap-2 rounded-md bg-surface-2 p-3 text-sm text-text"><x-ui.icon name="info" class="mt-0.5 size-4 shrink-0 text-info" />{{ __('master.form.never_deleted') }}</p>
            @endif

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('admin.master.index', $resource)" variant="secondary">{{ __('master.back') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
