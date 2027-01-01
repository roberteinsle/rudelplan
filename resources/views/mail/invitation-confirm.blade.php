<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#e6f0ee;color:#12302f;font-family:Arial,sans-serif;font-size:16px;line-height:1.5">
    <div style="max-width:480px;margin:0 auto;padding:24px;background:#ffffff;border-radius:20px">
        <p style="margin:0">{{ __('invitation.confirm_mail.greeting') }}</p>
        <p style="margin:16px 0 0">{{ __('invitation.confirm_mail.intro', ['app' => config('app.name')]) }}</p>
        <p style="margin:24px 0"><a href="{{ $url }}" style="display:inline-block;padding:14px 24px;background:#ffc145;color:#12302f;border-radius:999px;font-weight:bold;text-decoration:none">{{ __('invitation.confirm') }}</a></p>
        <p style="margin:0">{{ __('invitation.confirm_mail.valid', ['days' => $days]) }}</p>
        <p style="margin:16px 0 0;color:#4f6664;font-size:14px">{{ __('invitation.confirm_mail.ignore') }}</p>
    </div>
</body>
</html>
