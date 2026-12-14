<x-layouts.admin :title="__('roles.matrix.title')" active="roles">
    <x-slot:subnav><x-app.admin-tabs active="roles" /></x-slot:subnav>
    <x-slot:actions>
        <x-ui.button :href="route('admin.roles.index')" variant="secondary">{{ __('roles.matrix.back') }}</x-ui.button>
    </x-slot:actions>

    <div class="flex flex-col gap-4">
        <p class="max-w-2xl text-sm text-muted">{{ __('roles.matrix.note') }}</p>

        {{-- Setiap sel memuat ikon dan teks tersembunyi (bukan warna saja, DESIGN_SYSTEM §2.3). Kolom permission menempel di kiri. --}}
        {{-- relative: tanpa ini teks sr-only di sel yang tergulir menambah lebar halaman di HP --}}
        <x-ui.table :caption="__('roles.matrix.title')" class="relative">
            <x-slot:head>
                <tr>
                    <th scope="col" class="sticky left-0 z-1 bg-surface text-left">{{ __('roles.matrix.permission') }}</th>
                    @foreach ($roles as $role)
                        <th scope="col" class="text-center">
                            <a href="{{ route('admin.roles.edit', $role) }}" class="inline-flex min-h-11 items-center font-semibold text-link underline-offset-2 hover:underline"
                                aria-label="{{ __('roles.matrix.edit_role', ['label' => $role->label]) }}">{{ $role->label }}</a>
                        </th>
                    @endforeach
                </tr>
            </x-slot:head>
            @foreach ($groups as $group => $permissions)
                <tr>
                    <th scope="colgroup" colspan="{{ $roles->count() + 1 }}" class="bg-surface-2 text-left text-xs font-semibold uppercase tracking-wide text-muted">
                        {{ \Illuminate\Support\Facades\Lang::has('roles.matrix.groups.'.$group) ? __('roles.matrix.groups.'.$group) : $group }}
                    </th>
                </tr>
                @foreach ($permissions as $permission)
                    <tr>
                        <th scope="row" class="sticky left-0 z-1 bg-surface text-left font-normal"><code class="text-xs">{{ $permission->name }}</code></th>
                        @foreach ($roles as $role)
                            @php $has = isset($granted[$role->id][$permission->id]); @endphp
                            <td class="text-center" data-granted="{{ $has ? '1' : '0' }}">
                                <span class="inline-flex min-h-11 items-center justify-center {{ $has ? 'text-success' : 'text-muted' }}">
                                    <x-ui.icon :name="$has ? 'circle-check' : 'minus'" class="size-5" />
                                    <span class="sr-only">{{ $has ? __('roles.matrix.granted') : __('roles.matrix.denied') }}</span>
                                </span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
        </x-ui.table>

        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
            <span>{{ __('roles.matrix.legend') }}:</span>
            <span class="inline-flex items-center gap-1.5 text-success"><x-ui.icon name="circle-check" class="size-4" />{{ __('roles.matrix.granted') }}</span>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="minus" class="size-4" />{{ __('roles.matrix.denied') }}</span>
        </p>
    </div>
</x-layouts.admin>
