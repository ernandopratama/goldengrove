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
@endphp
<x-layouts.base :title="__('master.resources.'.$resource)">
    <main class="mx-auto w-full max-w-3xl px-4 py-6">
        <div class="mb-4 flex items-center gap-3">
            <h1 class="min-w-0 flex-1 font-display text-2xl font-bold text-strong">{{ __('master.resources.'.$resource) }}</h1>
            <x-ui.button :href="route('admin.master.create', $resource)" icon="plus">{{ __('master.add') }}</x-ui.button>
        </div>

        <nav aria-label="{{ __('master.menu') }}" class="mb-4 flex flex-wrap gap-2">
            @foreach (array_keys(\App\Domain\MasterData\MasterResources::all()) as $key)
                <a href="{{ route('admin.master.index', $key) }}" @if ($key === $resource) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-semibold {{ $key === $resource ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-strong' }}">{{ __('master.resources.'.$key) }}</a>
            @endforeach
        </nav>

        <ul class="flex flex-col gap-3">
            @forelse ($items as $item)
                <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface p-4 {{ ($item->is_active ?? true) ? '' : 'opacity-70' }}">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-strong">{{ $title($item) }}
                            @unless ($item->is_active ?? true) <span class="text-sm font-normal text-muted">({{ __('master.inactive') }})</span> @endunless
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
                <li class="rounded-lg border border-border bg-surface p-4 text-muted">{{ __('ui.empty.title') }}</li>
            @endforelse
        </ul>

        <p class="mt-6"><a href="{{ route('app.home') }}" class="text-sm text-muted underline">{{ __('master.back') }}</a></p>
    </main>
</x-layouts.base>
