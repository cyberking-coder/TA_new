<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Local-dev + test provider. Writes the message to storage/logs/laravel.log
 * so you can read the OTP without buying credits. Always succeeds.
 */
class LogSmsProvider implements SmsProvider
{
    public function send(string $mobile, string $message, string $channel = 'sms'): array
    {
        Log::channel('stack')->info('[SMS LOG DRIVER] channel='.$channel.' to='.$mobile.' body='.$message);
        return ['ok' => true, 'provider' => 'log', 'channel' => $channel, 'response' => 'logged'];
    }

    public function supportsChannel(string $channel): bool
    {
        return in_array($channel, ['sms', 'whatsapp'], true);
    }
}
