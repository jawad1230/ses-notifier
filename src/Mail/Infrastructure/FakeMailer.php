<?php

namespace App\Mail\Infrastructure;

use App\Mail\Domain\Email;
use App\Mail\Domain\MailerInterface;

final class FakeMailer implements MailerInterface
{
    /** @var Email[] */
    public array $sentEmails = [];

    public function send(Email $email): void
    {
        $this->sentEmails[] = $email;
    }
}
