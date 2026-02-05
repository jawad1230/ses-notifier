<?php

namespace App\Mail\Message;

use App\Mail\Domain\Email;

final readonly class SendEmailMessage
{
    public function __construct(
        public Email $email
    ) {}
}
