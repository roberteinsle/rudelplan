<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;padding:24px;background:#e6f0ee;color:#12302f;font-family:Arial,sans-serif;font-size:16px;line-height:1.5">
    <div style="max-width:480px;margin:0 auto;padding:24px;background:#ffffff;border-radius:20px">
        <p style="margin:0">{{ __('invitation.received_mail.greeting', ['name' => $firstName]) }}</p>
        <p style="margin:16px 0 0">{{ $body }}</p>
    </div>
</body>
</html>
