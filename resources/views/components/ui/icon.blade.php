@props(['name'])
@php
    // Hanya nama ikon Lucide yang ada di resources/svg/lucide (berkas tepercaya, sudah diperiksa D-038).
    $svg = '';
    if (is_string($name) && preg_match('/^[a-z0-9-]+$/', $name)) {
        $path = resource_path("svg/lucide/{$name}.svg");
        if (is_file($path)) {
            $svg = preg_replace('/<!--.*?-->\s*/s', '', file_get_contents($path));
            $svg = preg_replace('/\sclass="[^"]*"/', '', $svg, 1);
            $svg = preg_replace('/\s(width|height)="24"/', '', $svg);
            $svg = preg_replace('/^<svg/', '<svg '.$attributes->merge(['class' => 'size-5 shrink-0', 'aria-hidden' => 'true', 'focusable' => 'false'])->toHtml(), trim($svg), 1);
        }
    }
@endphp
{!! $svg !!}
