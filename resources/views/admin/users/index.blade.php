@php
    $filtered = $q !== '' || $roleId > 0 || $status !== '';
    $initials = fn (string $name) => \Illuminate\Support\Str::of($name)->squish()->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('');
@endphp
<x-layouts.admin :title="__('users.title')" active="users">
    <x-slot:actions>
        <x-ui.button :href="route('admin.users.create')" icon="plus">{{ __('users.create') }}</x-ui.button>
    </x-slot:actions>
    <x-slot:subnav><x-app.admin-tabs active="users" /></x-slot:subnav>

    <div class="flex flex-col gap-4">
        @if (session('status'))
            <p role="status" class="rounded-md border border-border bg-surface p-3 text-sm text-strong">{{ __('users.flash.'.session('status')) }}</p>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" role="search" aria-label="{{ __('users.filter.label') }}"
            class="grid gap-3 rounded-lg border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_repeat(2,minmax(0,1fr))]">
            <x-ui.field for="q" :label="__('users.filter.search')">
                <x-ui.input id="q" name="q" type="search" :value="$q" maxlength="60" />
            </x-ui.field>
            <x-ui.field for="role" :label="__('users.filter.role')">
                <x-ui.select id="role" name="role">
                    <option value="">{{ __('users.filter.all') }}</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r->id }}" @selected($roleId === $r->id)>{{ $r->label }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field for="status" :label="__('users.filter.status')">
                <x-ui.select id="status" name="status">
                    <option value="">{{ __('users.filter.all') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('users.active') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('users.inactive') }}</option>
                </x-ui.select>
            </x-ui.field>
            <div class="flex gap-3 sm:col-span-2 lg:col-span-3">
                <x-ui.button type="submit">{{ __('users.filter.apply') }}</x-ui.button>
                @if ($filtered)
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">{{ __('users.filter.reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        <p class="text-sm text-muted" aria-live="polite">{{ __('users.filter.count', ['shown' => $users->count(), 'total' => $total]) }}</p>

        @if ($users->isEmpty())
            <p class="rounded-lg border border-border bg-surface p-4 text-muted">{{ $filtered ? __('users.filter.no_match') : __('ui.empty.title') }}</p>
        @else
            {{-- Desktop: tabel. HP: kartu. Status selalu teks + ikon, bukan warna saja. --}}
            <x-ui.table :caption="__('users.title')" class="hidden lg:block">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('users.col.user') }}</th>
                        <th scope="col">{{ __('users.col.roles') }}</th>
                        <th scope="col">{{ __('users.col.status') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('users.edit') }}</span></th>
                    </tr>
                </x-slot:head>
                @foreach ($users as $u)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 font-display text-sm font-bold text-strong" aria-hidden="true">{{ $initials($u->name) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-strong">{{ $u->name }}</p>
                                    <p class="truncate text-xs text-muted">{{ $u->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $u->roles->pluck('label')->join(', ') ?: __('users.no_role') }}</td>
                        <td>
                            <x-ui.badge :tone="$u->is_active ? 'success' : 'neutral'" :icon="$u->is_active ? 'circle-check' : 'minus'">{{ $u->is_active ? __('users.active') : __('users.inactive') }}</x-ui.badge>
                        </td>
                        <td class="text-right"><x-ui.button :href="route('admin.users.edit', $u)" variant="secondary">{{ __('users.edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>

            <ul class="flex flex-col gap-3 lg:hidden">
                @foreach ($users as $u)
                    <li class="flex flex-wrap items-center gap-3 rounded-lg border border-border bg-surface p-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-surface-2 font-display text-sm font-bold text-strong" aria-hidden="true">{{ $initials($u->name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-strong">{{ $u->name }}</p>
                            <p class="truncate text-sm text-muted">{{ $u->email }}</p>
                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                                <span>{{ $u->roles->pluck('label')->join(', ') ?: __('users.no_role') }}</span>
                                <x-ui.badge :tone="$u->is_active ? 'success' : 'neutral'" :icon="$u->is_active ? 'circle-check' : 'minus'">{{ $u->is_active ? __('users.active') : __('users.inactive') }}</x-ui.badge>
                            </p>
                        </div>
                        <x-ui.button :href="route('admin.users.edit', $u)" variant="secondary">{{ __('users.edit') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.admin>
