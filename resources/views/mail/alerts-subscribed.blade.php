<!doctype html>
<html>
<body style="font-family: system-ui, sans-serif; color: #1e2926; max-width: 560px; margin: 24px auto; line-height: 1.5;">
    <p>Hi {{ $firstName ?: 'there' }},</p>

    <p>You're now subscribed to <strong>{{ $audienceLabel }}</strong> alerts from the Territorial Army exam guide.</p>

    <p>We'll send SMS notifications to <strong>{{ $mobile }}</strong> when there's a recruitment notice, admit card, result, or important update for this audience.</p>

    <p style="font-size: 13px; color:#4a5551; border-top: 1px solid #e3e6e1; padding-top: 14px; margin-top: 24px;">
        Didn't subscribe? You can
        <a href="{{ $unsubscribeUrl }}" style="color:#173d32;">unsubscribe here</a>
        and we'll stop sending alerts to this number.
    </p>

    <p style="font-size: 12px; color:#4a5551;">
        This email was sent by the Territorial Army exam guide — an independent publisher.
    </p>
</body>
</html>
