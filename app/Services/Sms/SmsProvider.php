<?php

namespace App\Services\Sms;

interface SmsProvider
{
    /**
     * Send a transactional SMS or WhatsApp message.
     *
     * $channel: 'sms' (default) | 'whatsapp'. A provider that cannot
     * serve the requested channel should fall back to SMS and set
     * response['channel'] to what actually went out.
     *
     * @return array{ok: bool, provider: string, channel?: string, response?: string, error?: string}
     */
    public function send(string $mobile, string $message, string $channel = 'sms'): array;

    /**
     * Whether this provider can actually deliver on the requested channel.
     * The UI uses this to decide whether to render the "Send via WhatsApp"
     * button.
     */
    public function supportsChannel(string $channel): bool;
}
