<!doctype html>
<html>
<body style="font-family: system-ui, sans-serif; color: #1e2926; max-width: 560px; margin: 24px auto; line-height: 1.5;">
    <p>Hi {{ $name ?: 'there' }},</p>

    <p>You're registered for <strong>{{ $examName }}</strong> result notifications.</p>

    <table style="border-collapse:collapse; margin:16px 0; font-size:14px;">
        <tr><td style="padding:4px 14px 4px 0; color:#4a5551;">Examination</td><td style="padding:4px 0;"><strong>{{ $examName }}</strong></td></tr>
        <tr><td style="padding:4px 14px 4px 0; color:#4a5551;">Roll number</td><td style="padding:4px 0;"><strong>{{ $rollNumber }}</strong></td></tr>
        <tr><td style="padding:4px 14px 4px 0; color:#4a5551;">Mobile</td><td style="padding:4px 0;"><strong>{{ $mobile }}</strong></td></tr>
    </table>

    <p>When the result is published, we'll email you here and send an SMS to the mobile above with a direct link.</p>

    <p style="font-size: 13px; color:#4a5551; border-top: 1px solid #e3e6e1; padding-top: 14px; margin-top: 24px;">
        Didn't register for this? You can ignore this message — we only send result updates to confirmed registrations.
    </p>

    <p style="font-size: 12px; color:#4a5551;">
        This email was sent by the Territorial Army exam guide — an independent publisher.
    </p>
</body>
</html>
