<?php

namespace App\Mail\Application;

use App\Mail\Domain\Email;

final readonly class SendEmailBatchUseCase
{
    public function __construct(
        private SendEmailUseCase $sendEmail
    ) {}

    /**
     * @param Email[] $emails
     */
    public function execute(array $emails): void
    {
        foreach ($emails as $email) {
            $this->sendEmail->execute($email);
        }
    }
}