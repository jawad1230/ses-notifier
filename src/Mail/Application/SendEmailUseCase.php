<?php

namespace App\Mail\Application;

use App\Mail\Domain\Email;
use App\Mail\Domain\MailerInterface;

final readonly class SendEmailUseCase
{
    public function __construct(
        private MailerInterface $mailer
    ) {
    }

    public function execute(Email $email): void
    {
        $this->mailer->send($email);
    }
}
