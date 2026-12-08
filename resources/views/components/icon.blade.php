@props(['name', 'fallback' => '', 'size' => 24])

@php($iconUrl = \App\Support\Icons::url($name))

@if ($iconUrl)
    <img src="{{ $iconUrl }}" alt="" width="{{ $size }}" height="{{ $size }}"
         {{ $attributes->merge(['class' => 'icon']) }}>
@else
    <span {{ $attributes->merge(['class' => 'icon-fallback']) }} aria-hidden="true">{{ $fallback }}</span>
@endif
