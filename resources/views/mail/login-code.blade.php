<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#e6f0ee;color:#12302f;font-family:Arial,sans-serif;font-size:16px;line-height:1.5">
    <div style="max-width:480px;margin:0 auto;padding:24px;background:#ffffff;border-radius:20px">
        <p style="margin:0">{{ __('auth.mail.intro', ['app' => config('app.name')]) }}</p>
        <p style="margin:20px 0;font-size:34px;font-weight:bold;letter-spacing:6px">{{ $code }}</p>
        <p style="margin:0">{{ __('auth.mail.valid', ['minutes' => $minutes]) }}</p>
        <p style="margin:16px 0 0;color:#4f6664;font-size:14px">{{ __('auth.mail.ignore') }}</p>
    </div>
</body>
</html>
