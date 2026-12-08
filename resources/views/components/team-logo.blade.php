@props(['src' => null, 'name' => '', 'size' => 24])

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" loading="lazy"
         {{ $attributes->merge(['class' => 'team-logo']) }}
         style="width: {{ $size }}px; height: {{ $size }}px;">
@endif
