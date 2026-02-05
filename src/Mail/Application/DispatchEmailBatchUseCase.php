<?php

namespace App\Mail\Application;

use App\Mail\Domain\Email;
use App\Mail\Domain\EmailRecipient;
use App\Mail\Message\SendEmailMessage;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class DispatchEmailBatchUseCase
{
    public function __construct(
        private MessageBusInterface $bus
    ) {}

    /**
     * @param string[] $recipients
     */
    public function execute(
        string $subject,
        string $body,
        array $recipients
    ): void {
        foreach ($recipients as $recipientEmail) {
            $email = new Email(
                subject: $subject,
                body: $body,
                recipients: [
                    new EmailRecipient($recipientEmail),
                ]
            );

            $this->bus->dispatch(
                new SendEmailMessage($email)
            );
        }
    }
}
