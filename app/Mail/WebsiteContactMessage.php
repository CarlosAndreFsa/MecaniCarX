<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WebsiteContactMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $senderPhone,
        public string $topic,
        public string $messageBody,
    ) {}

    public function build(): self
    {
        return $this->subject('Contato pelo site MecaniCarX: '.$this->topic)
            ->view('emails.website-contact');
    }
}
