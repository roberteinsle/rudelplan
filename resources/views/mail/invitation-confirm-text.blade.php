{{-- Plain text: escaping is only for HTML --}}
{!! __('invitation.confirm_mail.greeting') !!}

{!! __('invitation.confirm_mail.intro', ['app' => config('app.name')]) !!}

{!! $url !!}

{{ __('invitation.confirm_mail.valid', ['days' => $days]) }}

{{ __('invitation.confirm_mail.ignore') }}
