<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

/**
 * Fast2SMS transactional SMS + WhatsApp provider.
 *
 * Config expected under services.fast2sms:
 *   api_key                (required)
 *   sender_id              (optional; used on "dlt" route when a DLT sender is approved)
 *   route                  (default: "q" — quick transactional; use "dlt" with
 *                           a message_id for DLT-compliant sender IDs)
 *   message_id             (required when route = "dlt")
 *   whatsapp_message_id    (optional; when set, enables the "whatsapp" channel
 *                           via Fast2SMS WhatsApp Business API with that template id)
 *
 * Docs: https://docs.fast2sms.com
 */
class Fast2SmsProvider implements SmsProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $route = 'q',
        private readonly ?string $senderId = null,
        private readonly ?string $messageId = null,
        private readonly ?string $whatsappMessageId = null,
    ) {}

    public function supportsChannel(string $channel): bool
    {
        if ($channel === 'sms') return $this->apiKey !== '';
        if ($channel === 'whatsapp') return $this->apiKey !== '' && (string) $this->whatsappMessageId !== '';
        return false;
    }

    public function send(string $mobile, string $message, string $channel = 'sms'): array
    {
        if ($this->apiKey === '') {
            return ['ok' => false, 'provider' => 'fast2sms', 'channel' => $channel, 'error' => 'missing api_key'];
        }

        $mobile = preg_replace('/\D+/', '', $mobile);
        if (str_starts_with($mobile, '91') && strlen($mobile) === 12) {
            $mobile = substr($mobile, 2);
        }
        if (strlen($mobile) !== 10) {
            return ['ok' => false, 'provider' => 'fast2sms', 'channel' => $channel, 'error' => 'invalid mobile format'];
        }

        if ($channel === 'whatsapp' && $this->supportsChannel('whatsapp')) {
            return $this->sendWhatsapp($mobile, $message);
        }

        // SMS path (also the fallback when whatsapp was asked for but not configured).
        $actualChannel = 'sms';
        $payload = [
            'route' => $this->route,
            'numbers' => $mobile,
            'message' => $message,
            'language' => 'english',
            'flash' => 0,
        ];
        if ($this->route === 'dlt') {
            $payload['message'] = $this->messageId ?? '';
            $payload['variables_values'] = $message;
            if ($this->senderId) $payload['sender_id'] = $this->senderId;
        }

        try {
            $resp = Http::withHeaders(['authorization' => $this->apiKey])
                ->timeout(8)
                ->asForm()
                ->post('https://www.fast2sms.com/dev/bulkV2', $payload);

            $body = $resp->json();
            $ok = $resp->successful() && (($body['return'] ?? false) === true);
            return [
                'ok' => $ok,
                'provider' => 'fast2sms',
                'channel' => $actualChannel,
                'response' => substr(json_encode($body) ?: $resp->body(), 0, 240),
                'error' => $ok ? null : ($body['message'][0] ?? 'send failed'),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'provider' => 'fast2sms', 'channel' => $actualChannel, 'error' => $e->getMessage()];
        }
    }

    private function sendWhatsapp(string $mobile, string $message): array
    {
        // Fast2SMS WhatsApp API expects the approved template id + the dynamic
        // "variables_values" that are substituted into the template at send time.
        // The message string we're handed by OtpService contains the OTP; the
        // template on Fast2SMS's end only needs the 6-digit code as its single
        // variable, which we extract here.
        $code = '';
        if (preg_match('/\b(\d{6})\b/', $message, $m)) {
            $code = $m[1];
        }

        try {
            $resp = Http::withHeaders(['authorization' => $this->apiKey])
                ->timeout(8)
                ->asForm()
                ->post('https://www.fast2sms.com/dev/whatsapp', [
                    'authorization'     => $this->apiKey,
                    'message_id'        => $this->whatsappMessageId,
                    'numbers'           => $mobile,
                    'variables_values'  => $code !== '' ? $code : $message,
                ]);

            $body = $resp->json();
            $ok = $resp->successful() && (($body['return'] ?? false) === true);
            return [
                'ok' => $ok,
                'provider' => 'fast2sms',
                'channel' => 'whatsapp',
                'response' => substr(json_encode($body) ?: $resp->body(), 0, 240),
                'error' => $ok ? null : ($body['message'][0] ?? ($body['message'] ?? 'whatsapp send failed')),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'provider' => 'fast2sms', 'channel' => 'whatsapp', 'error' => $e->getMessage()];
        }
    }
}
