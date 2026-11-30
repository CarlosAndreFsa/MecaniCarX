<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyBlockedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $adminName,
        public string $companyName,
        public string $reason,
    ) {}

    public function build(): self
    {
        return $this->subject('Bloqueio do acesso à empresa no MecaniCarX')
            ->view('emails.company-blocked');
    }
}
