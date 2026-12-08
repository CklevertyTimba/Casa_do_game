@props(['size' => 32])
@php($gid = 'cg' . substr(md5(uniqid('', true)), 0, 8))
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 48 48"
     role="img" aria-label="Casa do Game" {{ $attributes }}>
    <defs>
        <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#12A06A"/>
            <stop offset="1" stop-color="#0F2240"/>
        </linearGradient>
    </defs>
    <rect width="48" height="48" rx="12" fill="url(#{{ $gid }})"/>
    <circle cx="24" cy="24" r="12" fill="none" stroke="#fff" stroke-width="2.2"/>
    <path d="M24 16.2l6 4.4-2.3 7h-7.4l-2.3-7z" fill="#fff"/>
    <path d="M24 12v4.2M12.6 20.3l4.1 1.4M35.4 20.3l-4.1 1.4M17.6 33.6l3.4-4.3M30.4 33.6l-3.4-4.3"
          stroke="#fff" stroke-width="2" stroke-linecap="round" fill="none"/>
</svg>
