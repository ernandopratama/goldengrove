{{-- Dipakai di dalam x-ui.field; id harus sama dengan atribut for pada field. --}}
@props(['id', 'error' => false, 'hint' => false])
<input id="{{ $id }}"
    @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
    {{ $attributes->merge(['type' => 'text', 'class' => 'gg-control']) }}>
