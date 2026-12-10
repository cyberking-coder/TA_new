<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AlertsSubscribedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $firstName,
        public string $audience,
        public string $mobile,
        public string $unsubscribeUrl,
    ) {}

    public function build(): self
    {
        $audienceLabel = $this->audience === 'gd'
            ? 'GD / Rally / Soldier'
            : 'Civilian Officer';

        return $this
            ->subject("You're subscribed to {$audienceLabel} alerts")
            ->html(view('mail.alerts-subscribed', [
                'firstName'      => $this->firstName,
                'audience'       => $this->audience,
                'audienceLabel'  => $audienceLabel,
                'mobile'         => $this->mobile,
                'unsubscribeUrl' => $this->unsubscribeUrl,
            ])->render());
    }
}
