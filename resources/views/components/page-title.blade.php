@props(['title', 'subtitle' => null])
<div class="flex items-center justify-between gap-3 px-1">
    <div class="min-w-0">
        <h1 class="text-3xl wrap-break-word">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
