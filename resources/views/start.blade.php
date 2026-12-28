@extends('layouts.app')

@section('content')
    <main class="mx-auto flex min-h-dvh max-w-xl flex-col justify-center gap-8 px-5 py-10">
        <header>
            <h1 class="font-heading text-4xl font-extrabold sm:text-5xl">{{ config('app.name') }}</h1>
            <p class="mt-3 text-lg text-muted">{{ __('start.tagline') }}</p>
        </header>

        <section class="rounded-3xl bg-card p-6">
            <h2 class="font-heading text-xl font-extrabold">{{ __('start.status_title') }}</h2>
            <p class="mt-2 leading-relaxed">{{ __('start.status_text') }}</p>
            <a href="{{ config('app.source_url') }}"
               class="mt-5 inline-flex min-h-12 items-center rounded-full bg-sun px-6 font-semibold text-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-petrol">
                {{ __('start.source') }}
            </a>
        </section>
    </main>
@endsection
