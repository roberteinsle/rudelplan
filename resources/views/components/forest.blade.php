{{-- Pine forest behind the 404 page: low in the middle so the text stays free, high at both sides --}}
@php
    $layers = [
        ['fill-white/10', 58, 366, 130, 210, 61],
        ['fill-ink/40', 74, 392, 95, 230, 47],
        ['fill-ink/80', 92, 420, 60, 240, 83],
    ];
@endphp
<svg {{ $attributes }} viewBox="0 0 1600 480" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    @foreach ($layers as [$fill, $step, $ground, $height, $rise, $noise])
        <g class="{{ $fill }}">
            @php
                $path = "M0 {$ground}Q800 ".($ground - 24)." 1600 {$ground}V480H0Z";
                for ($x = $loop->index * 23; $x < 1640; $x += $step) {
                    $h = round($height + $rise * (abs($x - 800) / 800) ** 1.4 + ($x * $noise) % 53);
                    foreach ([[1, 0.6, 0.13], [0.72, 0.3, 0.19], [0.45, 0, 0.25]] as [$top, $bottom, $width]) {
                        $path .= sprintf('M%d %dL%d %dH%dZ', $x, $ground + 8 - $h * $top, $x + $h * $width, $ground + 8 - $h * $bottom, $x - $h * $width);
                    }
                }
            @endphp
            <path d="{{ $path }}"/>
        </g>
    @endforeach
    <path d="M0 432Q800 396 1600 432V480H0Z" class="fill-ink"/>
</svg>
