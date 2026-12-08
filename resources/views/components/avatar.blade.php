@props(['src' => null, 'name' => '', 'size' => 40])

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" loading="lazy"
         {{ $attributes->merge(['class' => 'avatar']) }}
         style="width: {{ $size }}px; height: {{ $size }}px;">
@else
    <span {{ $attributes->merge(['class' => 'avatar avatar-fallback']) }}
          style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.42) }}px;"
          aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $name, 0, 1)) }}</span>
@endif
