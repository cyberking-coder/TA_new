<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Support\SecurityHold;
use Illuminate\Console\Command;

class SecurityHoldCommand extends Command
{
    protected $signature = 'security:hold {state? : on, off or status}';
    protected $description = 'Pause (on) or resume (off) rate limits, bot checks and security headers';

    public function handle(): int
    {
        $state = strtolower((string) ($this->argument('state') ?? 'status'));
        if (in_array($state, ['on', 'off'], true)) {
            AppSetting::set(SecurityHold::KEY, $state === 'on' ? '1' : '0');
        } elseif ($state !== 'status') {
            $this->error('Use: php artisan security:hold on | off | status');
            return self::FAILURE;
        }
        $this->info(SecurityHold::on()
            ? 'Security is ON HOLD: rate limits, review bot checks and security headers are paused.'
            : 'Security is ACTIVE: all protections are on.');
        return self::SUCCESS;
    }
}
