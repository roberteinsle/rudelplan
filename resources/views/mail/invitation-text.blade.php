{{-- Plain text: escaping would only garble names like O'Brien --}}
{!! __('invitation.mail.greeting', ['name' => $firstName]) !!}

{!! __('invitation.mail.intro', ['app' => config('app.name')]) !!}

{!! $url !!}

{{ __('invitation.mail.valid', ['days' => $days]) }}

{{ __('invitation.mail.ignore') }}
