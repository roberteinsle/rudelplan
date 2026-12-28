{{-- Stands alone: error pages must also work when something in the normal layout fails --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __("errors.$code.title") }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-background font-sans text-ink antialiased">
    <main class="mx-auto flex min-h-dvh max-w-xl flex-col items-start justify-center gap-4 px-5">
        <h1 class="text-3xl">{{ __("errors.$code.title") }}</h1>
        <p class="text-lg leading-relaxed text-muted">{{ __("errors.$code.text") }}</p>
        <a href="/" class="button button-primary mt-2">{{ __('errors.home') }}</a>
    </main>
</body>
</html>
