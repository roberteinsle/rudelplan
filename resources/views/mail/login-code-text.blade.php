{{ __('auth.mail.intro', ['app' => config('app.name')]) }}

{{ $code }}

{{ __('auth.mail.valid', ['minutes' => $minutes]) }}

{{ __('auth.mail.ignore') }}
