<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResultRegisteredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $examName,
        public string $rollNumber,
        public string $mobile,
    ) {}

    public function build(): self
    {
        return $this
            ->subject("You're registered for {$this->examName} results")
            ->html(view('mail.result-registered', [
                'name'       => $this->name,
                'examName'   => $this->examName,
                'rollNumber' => $this->rollNumber,
                'mobile'     => $this->mobile,
            ])->render());
    }
}
