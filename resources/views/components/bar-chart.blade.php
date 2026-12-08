@props(['labels' => [], 'values' => [], 'color' => '#0B7A4B', 'height' => 180, 'title' => 'Gráfico de barras'])
@php
    $values = array_map('intval', array_values($values));
    $count  = max(1, count($values));
    $max    = max(array_merge([1], $values));
    $width  = 320;
    $top    = 24;
    $bottom = 28;
    $plotH  = $height - $top - $bottom;
    $slot   = ($width - 20) / $count;
    $barW   = min(34, $slot * 0.58);
@endphp
<svg viewBox="0 0 {{ $width }} {{ $height }}" class="w-100" role="img" aria-label="{{ $title }}">
    <title>{{ $title }}</title>
    <line x1="10" y1="{{ $top + $plotH }}" x2="{{ $width - 10 }}" y2="{{ $top + $plotH }}" stroke="#e2e8f0" stroke-width="1"/>
    @foreach ($values as $i => $value)
        @php
            $barH = $value > 0 ? max(3, ($value / $max) * $plotH) : 2;
            $x    = 10 + $slot * $i + ($slot - $barW) / 2;
            $y    = $top + $plotH - $barH;
        @endphp
        <rect x="{{ round($x, 1) }}" y="{{ round($y, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($barH, 1) }}"
              rx="4" fill="{{ $color }}" opacity="{{ $value > 0 ? 1 : 0.25 }}"/>
        @if ($value > 0)
            <text x="{{ round($x + $barW / 2, 1) }}" y="{{ round($y - 6, 1) }}" text-anchor="middle"
                  font-size="11" font-weight="600" fill="#334155">{{ $value }}</text>
        @endif
        <text x="{{ round($x + $barW / 2, 1) }}" y="{{ $height - 9 }}" text-anchor="middle"
              font-size="11" fill="#94a3b8">{{ $labels[$i] ?? '' }}</text>
    @endforeach
</svg>
