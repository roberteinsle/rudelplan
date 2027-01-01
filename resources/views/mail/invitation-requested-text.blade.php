{{-- Plain text: escaping would only garble names like O'Brien --}}
{!! __('invitation.requested_mail.intro', ['name' => $fullName, 'app' => config('app.name')]) !!}

{!! $url !!}

{{ __('invitation.requested_mail.text') }}
