@php
    $cell = function (array $f, $item) {
        $v = $item->{$f['name']};
        return match (true) {
            $f['type'] === 'checkbox' => $v ? __('master.yes') : __('master.no'),
            $f['type'] === 'percent' => \App\Support\Ui\Percent::format($v),
            $f['type'] === 'select' => __('master.options.'.$v),
            ($f['money'] ?? false) => \App\Support\Ui\Money::format((int) $v),
            default => $v === null || $v === '' ? '–' : $v,
        };
    };
    $keys = array_keys(\App\Domain\MasterData\MasterResources::all());
@endphp
<x-layouts.admin :title="__('master.resources.'.$resource)" active="master">
    <x-slot:subnav><x-app.admin-tabs active="master" /></x-slot:subnav>
    <x-slot:actions>
        <x-ui.button :href="route('admin.master.create', $resource)" icon="plus">{{ __('master.add') }}</x-ui.button>
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        {{-- Kategori: daftar vertikal di desktop, deretan tombol di HP. --}}
        <nav aria-label="{{ __('master.menu') }}" class="flex flex-wrap gap-2 lg:flex-col lg:gap-1 lg:self-start lg:rounded-lg lg:border lg:border-border lg:bg-surface lg:p-2">
            @foreach ($keys as $key)
                @php $on = $key === $resource; @endphp
                <a href="{{ route('admin.master.index', $key) }}" @if ($on) aria-current="page" @endif
                    class="gg-press inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-semibold lg:border-transparent {{ $on ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-strong hover:bg-surface-2 lg:bg-transparent' }}">{{ __('master.resources.'.$key) }}</a>
            @endforeach
        </nav>

        <div class="flex min-w-0 flex-col gap-4">
        @php $filtered = $q !== '' || $status !== '' || collect($filters)->filter()->isNotEmpty(); @endphp
        <form method="GET" action="{{ route('admin.master.index', $resource) }}" role="search" aria-label="{{ __('master.filter.label') }}"
            class="grid gap-3 rounded-lg border border-border bg-surface p-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.field for="q" :label="__('master.filter.search')" class="xl:col-span-2">
                <x-ui.input id="q" name="q" type="search" :value="$q" maxlength="60" />
            </x-ui.field>
            @foreach ($selects as $f)
                <x-ui.field :for="'f_'.$f['name']" :label="__('master.fields.'.$f['name'])">
                    <x-ui.select :id="'f_'.$f['name']" :name="'f_'.$f['name']">
                        <option value="">{{ __('master.filter.all') }}</option>
                        @foreach ($f['options'] as $opt)
                            <option value="{{ $opt }}" @selected($filters[$f['name']] === (string) $opt)>{{ __('master.options.'.$opt) }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
            @endforeach
            @if ($hasActive)
                <x-ui.field for="status" :label="__('master.filter.status')">
                    <x-ui.select id="status" name="status">
                        <option value="">{{ __('master.filter.all') }}</option>
                        <option value="active" @selected($status === 'active')>{{ __('master.filter.active') }}</option>
                        <option value="inactive" @selected($status === 'inactive')>{{ __('master.filter.inactive') }}</option>
                    </x-ui.select>
                </x-ui.field>
            @endif
            <div class="flex gap-3 sm:col-span-2 xl:col-span-4">
                <x-ui.button type="submit">{{ __('master.filter.apply') }}</x-ui.button>
                @if ($filtered)
                    <x-ui.button :href="route('admin.master.index', $resource)" variant="secondary">{{ __('master.filter.reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        <p class="text-sm text-muted" aria-live="polite">{{ __('master.filter.count', ['shown' => $items->count(), 'total' => $total]) }}</p>

        <ul class="flex min-w-0 flex-col gap-3">
            @forelse ($items as $item)
                @php $active = $item->is_active ?? true; @endphp
                <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border p-4 {{ $active ? 'bg-surface' : 'bg-surface-2' }}">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-x-2 font-semibold text-strong">
                            <span class="truncate">{{ $title($item) }}</span>
                            @unless ($active)
                                <span class="inline-flex items-center rounded-sm bg-surface px-1.5 text-xs font-semibold text-neutral">{{ __('master.inactive') }}</span>
                            @endunless
                        </p>
                        <p class="text-sm text-muted">
                            @foreach ($fields as $f)
                                @continue($f['name'] === 'name')
                                {{ __('master.fields.'.$f['name']) }}: {{ $cell($f, $item) }}@unless ($loop->last) · @endunless
                            @endforeach
                        </p>
                    </div>
                    <x-ui.button :href="route('admin.master.edit', [$resource, $item->id])" variant="secondary">{{ __('master.edit') }}</x-ui.button>
                </li>
            @empty
                <li class="rounded-lg border border-border bg-surface p-4 text-muted">{{ $filtered ? __('master.filter.no_match') : __('ui.empty.title') }}</li>
            @endforelse
        </ul>
        </div>
    </div>
</x-layouts.admin>
