@props([
    'title' => null,
    // 'light' | 'dark' untuk mengunci tema (mis. layar TV); null = ikuti pilihan pengguna/sistem.
    'theme' => null,
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($theme) data-theme="{{ $theme }}" data-theme-locked @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    {{-- Warna bilah status mengikuti tema aktif; diperbarui skrip tema (mobile-native §10). --}}
    <meta name="theme-color" content="#F7F4EC" data-light="#F7F4EC" data-dark="#0E1F16">
    <title>{{ $title ? $title.' · ' : '' }}{{ __('ui.brand') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/icon-64.png') }}">
    {{-- Set tema sebelum paint agar tidak berkedip (D-046). Preferensi tema boleh di localStorage (FRONTEND_ARCHITECTURE §4). --}}
    <script>
        (function (d) {
            var root = d.documentElement;
            if (root.hasAttribute('data-theme-locked')) return;
            var saved = null;
            try { saved = localStorage.getItem('gg-theme'); } catch (e) {}
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            root.setAttribute('data-theme', dark ? 'dark' : 'light');
        })(document);
        (function (d) {
            var m = d.querySelector('meta[name=theme-color]');
            if (m) m.content = d.documentElement.getAttribute('data-theme') === 'dark' ? m.dataset.dark : m.dataset.light;
        })(document);
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body {{ $attributes->merge(['class' => 'min-h-dvh bg-bg text-text antialiased']) }}>
    {{ $slot }}

    <div id="gg-toasts" class="gg-toast-region" role="status" aria-live="polite" aria-label="{{ __('ui.toast.region') }}"
        data-dismiss-label="{{ __('ui.toast.dismiss') }}"></div>
</body>
</html>
