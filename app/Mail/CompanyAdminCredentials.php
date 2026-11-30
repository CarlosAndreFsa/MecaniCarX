<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyAdminCredentials extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $adminName,
        public string $adminEmail,
        public string $temporaryPassword,
        public string $loginUrl,
    ) {}

    public function build(): self
    {
        return $this->subject('Acesso administrativo ao MecaniCarX')
            ->view('emails.company-admin-access');
    }
}
