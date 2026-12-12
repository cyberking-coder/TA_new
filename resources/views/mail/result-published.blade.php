<!doctype html>
<html>
<body style="font-family: system-ui, sans-serif; color: #1e2926; max-width: 560px; margin: 24px auto; line-height: 1.5;">
    <p>Hi {{ $name ?: 'there' }},</p>

    <p>The results for <strong>{{ $examName }}</strong> have been published.</p>

    <table style="border-collapse:collapse; margin:16px 0; font-size:14px;">
        <tr><td style="padding:4px 14px 4px 0; color:#4a5551;">Examination</td><td style="padding:4px 0;"><strong>{{ $examName }}</strong></td></tr>
        <tr><td style="padding:4px 14px 4px 0; color:#4a5551;">Roll number</td><td style="padding:4px 0;"><strong>{{ $rollNumber }}</strong></td></tr>
    </table>

    @if ($customMessage)
        <div style="background:#f6f3e8; border-left:3px solid #66775d; padding:12px 16px; margin:18px 0; font-size:14px;">
            {!! nl2br(e($customMessage)) !!}
        </div>
    @endif

    @if ($resultUrl)
        <p>
            <a href="{{ $resultUrl }}" style="background:#173d32; color:#fff; padding:10px 18px; text-decoration:none; border-radius:4px; display:inline-block;">
                View the result
            </a>
        </p>
    @else
        <p>Visit the examination page on <a href="https://territorialarmy.com">territorialarmy.com</a> for details on how to check your result.</p>
    @endif

    <p style="font-size: 12px; color:#4a5551; border-top: 1px solid #e3e6e1; padding-top: 14px; margin-top: 24px;">
        You received this because you registered for {{ $examName }} result notifications on territorialarmy.com. This email was sent by the Territorial Army exam guide — an independent publisher.
    </p>
</body>
</html>
