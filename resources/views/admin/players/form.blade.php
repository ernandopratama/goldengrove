@php $exists = $player->exists; @endphp
<x-layouts.admin :title="$exists ? __('players.edit_title', ['name' => $player->name]) : __('players.add')" active="players">
    <div class="mx-auto w-full max-w-3xl py-2">

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('players.flash.'.session('status')) }}</p>
        @endif

        @if ($duplicates->isNotEmpty())
            <div role="alert" class="mb-4 rounded-md border border-warning bg-warning-bg p-3 text-sm text-warning-text">
                <p class="font-semibold">{{ __('players.duplicate_name') }}</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($duplicates as $d)
                        <li><a class="underline" href="{{ route('admin.players.edit', $d) }}">#{{ $d->id }} {{ $d->name }}</a></li>
                    @endforeach
                </ul>
                <label class="mt-2 flex min-h-11 items-center gap-3">
                    <input type="checkbox" name="confirm_duplicate" value="1" form="player-form" class="size-5 accent-primary">
                    <span>{{ __('players.confirm_duplicate') }}</span>
                </label>
            </div>
        @endif

        <form id="player-form" method="POST" action="{{ $exists ? route('admin.players.update', $player) : route('admin.players.store') }}"
            class="flex flex-col gap-6 rounded-lg border border-border bg-surface p-5">
            @csrf
            @if ($exists) @method('PUT') @endif

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-1 font-display text-lg font-bold text-strong">{{ __('players.form.identity') }}</legend>
                <x-ui.field for="name" :label="__('players.name')" :error="$errors->first('name')" required>
                    <x-ui.input id="name" name="name" :value="old('name', $player->name)" :error="$errors->has('name')" maxlength="120" required />
                </x-ui.field>
                <x-ui.field for="nickname" :label="__('players.nickname')" :error="$errors->first('nickname')">
                    <x-ui.input id="nickname" name="nickname" :value="old('nickname', $player->nickname)" :error="$errors->has('nickname')" maxlength="60" />
                </x-ui.field>
                <div class="sm:col-span-2">
                    <x-ui.field for="whatsapp" :label="__('players.whatsapp')" :hint="__('master.phone_hint')" :error="$errors->first('whatsapp')">
                        <x-ui.input id="whatsapp" name="whatsapp" inputmode="tel" :value="old('whatsapp', $player->whatsapp)" :error="$errors->has('whatsapp')" :hint="true" maxlength="30" />
                    </x-ui.field>
                </div>
            </fieldset>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="mb-1 font-display text-lg font-bold text-strong">{{ __('players.form.membership') }}</legend>
                <x-ui.field for="level" :label="__('players.level')" :error="$errors->first('level')">
                    <x-ui.input id="level" name="level" list="level-options" :value="old('level', $player->level)" :error="$errors->has('level')" maxlength="30" />
                </x-ui.field>
                <x-ui.field for="member_type" :label="__('players.member_type')" :error="$errors->first('member_type')">
                    <x-ui.input id="member_type" name="member_type" list="member-options" :value="old('member_type', $player->member_type)" :error="$errors->has('member_type')" maxlength="30" />
                </x-ui.field>
                <p class="text-sm text-muted sm:col-span-2">{{ __('players.form.suggest') }}</p>
                <x-ui.field for="main_coach_id" :label="__('players.main_coach')" :error="$errors->first('main_coach_id')">
                    <x-ui.select id="main_coach_id" name="main_coach_id" :error="$errors->has('main_coach_id')">
                        <option value="">–</option>
                        @foreach ($coaches as $c)
                            <option value="{{ $c->id }}" @selected((string) old('main_coach_id', $player->main_coach_id) === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field for="joined_at" :label="__('players.joined_at')" :error="$errors->first('joined_at')">
                    <x-ui.input id="joined_at" name="joined_at" type="date" :value="old('joined_at', $player->joined_at)" :error="$errors->has('joined_at')" />
                </x-ui.field>
                <div class="sm:col-span-2">
                    <x-ui.field for="notes" :label="__('players.notes')" :error="$errors->first('notes')">
                        <x-ui.textarea id="notes" name="notes" :error="$errors->has('notes')" maxlength="2000">{{ old('notes', $player->notes) }}</x-ui.textarea>
                    </x-ui.field>
                </div>
            </fieldset>

            <datalist id="level-options">@foreach ($options['levels'] as $o)<option value="{{ $o }}"></option>@endforeach</datalist>
            <datalist id="member-options">@foreach ($options['members'] as $o)<option value="{{ $o }}"></option>@endforeach</datalist>

            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('ui.actions.save') }}</x-ui.button>
                <x-ui.button :href="route('admin.players.index')" variant="secondary">{{ __('players.back') }}</x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
