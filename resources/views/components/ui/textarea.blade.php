@props(['id', 'error' => false, 'hint' => false])
<textarea id="{{ $id }}"
    @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
    {{ $attributes->merge(['rows' => 3, 'class' => 'gg-control resize-y']) }}>{{ $slot }}</textarea>
