{{-- Plain text: escaping would only garble names like O'Brien --}}
{!! __('invitation.received_mail.greeting', ['name' => $firstName]) !!}

{!! $body !!}
