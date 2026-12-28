@inject('site', 'App\Services\PublicSite')
@if ($links = $site->legalLinks())
    <nav {{ $attributes }} aria-label="{{ __('legal.links') }}">
        <ul class="flex flex-wrap gap-x-6">
            @foreach ($links as $label => $url)
                <li><a href="{{ $url }}" class="flex min-h-11 items-center underline hover:text-petrol">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
@endif
