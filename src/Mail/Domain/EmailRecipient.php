<?php

namespace App\Mail\Domain;

final readonly class EmailRecipient
{
    public function __construct(
        public string $email
    ) {
    }
}
