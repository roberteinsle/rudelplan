<section class="card">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-xl">{{ __('diet.summary') }}</h2>
        <a href="{{ route('diet.edit', [$trip, $me]) }}" class="button button-plain button-small -mr-3" aria-label="{{ __('diet.mine_change') }}"><x-symbol name="pencil" class="size-5"/>{{ __('diet.mine_short') }}</a>
    </div>
    @if ($diets->isEmpty() && $notes->isEmpty())
        <p class="mt-1 text-muted">{{ __('diet.nothing') }}</p>
    @else
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($diets as $label => $names)
                <li class="pill"><strong>{{ $label }}</strong> {{ $names }}</li>
            @endforeach
            @foreach ($notes as $member)
                <li class="pill"><strong class="wrap-anywhere">{{ $member->diet_note }}</strong> {{ $member->name }}</li>
            @endforeach
        </ul>
    @endif
</section>
