<?php

namespace App\Mail\Domain;

final readonly class Email
{
    /**
     * @param EmailRecipient[] $recipients
     */
    public function __construct(
        public string $subject,
        public string $body,
        public array $recipients
    ) {
    }
}
