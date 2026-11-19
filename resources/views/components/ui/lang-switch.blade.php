{{-- Pemilih bahasa (D-031). Tautan biasa dengan ?lang=, ditangani middleware SetLocale. --}}
<nav aria-label="{{ __('ui.language.label') }}" {{ $attributes->merge(['class' => 'inline-flex rounded-md border border-border bg-surface p-0.5']) }}>
    @foreach (config('app.supported_locales') as $code)
        @php $active = app()->getLocale() === $code; @endphp
        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" hreflang="{{ $code }}" lang="{{ $code }}"
            @if ($active) aria-current="true" @endif
            class="inline-flex min-h-10 min-w-11 items-center justify-center rounded-[8px] px-3 text-sm font-semibold {{ $active ? 'bg-primary text-on-primary' : 'text-strong hover:bg-surface-2' }}">
            <span class="sm:hidden">{{ strtoupper($code) }}</span>
            <span class="hidden sm:inline">{{ __('ui.language.'.$code) }}</span>
        </a>
    @endforeach
</nav>
