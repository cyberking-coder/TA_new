<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResultPublishedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $examName,
        public string $rollNumber,
        public ?string $resultUrl = null,
        public ?string $customMessage = null,
    ) {}

    public function build(): self
    {
        return $this
            ->subject("{$this->examName} — results are out")
            ->html(view('mail.result-published', [
                'name'          => $this->name,
                'examName'      => $this->examName,
                'rollNumber'    => $this->rollNumber,
                'resultUrl'     => $this->resultUrl,
                'customMessage' => $this->customMessage,
            ])->render());
    }
}
