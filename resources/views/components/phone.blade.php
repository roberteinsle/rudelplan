@props(['image', 'alt', 'eager' => false])
<div {{ $attributes->class('phone') }}>
    <img src="{{ Vite::asset("resources/images/start/$image.webp") }}" alt="{{ $alt }}" width="780" height="1600"
         @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
</div>
