@props(['variant' => 'primary', 'busy' => null])
<button {{ $attributes->class(['button', 'button-'.$variant]) }} data-busy="{{ $busy ?? __('app.saving') }}">{{ $icon ?? '' }}<span data-label>{{ $slot }}</span></button>
