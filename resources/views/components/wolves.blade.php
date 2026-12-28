{{-- The pack from the app icon (public/favicon.svg) without its background, for petrol areas --}}
@php
    $head = 'M-21 -27Q-22 -30 -19 -28L-8 -17Q0 -20 8 -17L19 -28Q22 -30 21 -27L22 -5L28 6Q22 13 12 15L6 24Q0 29 -6 24L-12 15Q-22 13 -28 6L-22 -5Z';
@endphp
<svg {{ $attributes }} viewBox="-10 0 140 58" aria-hidden="true">
    @foreach ([[17, 30, '0.8', 'fill-card'], [103, 30, '0.8', 'fill-card'], [60, 40, '1.05', 'fill-sun']] as [$x, $y, $scale, $fill])
        <g transform="translate({{ $x }} {{ $y }}) scale({{ $scale }})">
            <path d="{{ $head }}" class="{{ $fill }} stroke-petrol" stroke-width="5" stroke-linejoin="round" paint-order="stroke"/>
            <circle cx="-10.5" cy="0" r="3" class="fill-petrol"/>
            <circle cx="10.5" cy="0" r="3" class="fill-petrol"/>
            <path d="M-4 18H4L0 22Z" class="fill-petrol stroke-petrol" stroke-width="3" stroke-linejoin="round"/>
        </g>
    @endforeach
</svg>
