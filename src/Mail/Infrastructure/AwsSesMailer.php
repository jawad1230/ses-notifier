<?php

namespace App\Mail\Infrastructure;

use App\Mail\Domain\Email;
use App\Mail\Domain\MailerException;
use App\Mail\Domain\MailerInterface;
use Aws\Exception\AwsException;
use Aws\Ses\SesClient;

final class AwsSesMailer implements MailerInterface
{
    public function __construct(
        private SesClient $sesClient,
        private string $sender
    ) {
    }

    public function send(Email $email): void
    {
        try {
            $this->sesClient->sendEmail([
                'Source' => $this->sender,
                'Destination' => [
                    'ToAddresses' => array_map(
                        static fn($r) => $r->email,
                        $email->recipients
                    ),
                ],
                'Message' => [
                    'Subject' => [
                        'Data' => $email->subject,
                        'Charset' => 'UTF-8',
                    ],
                    'Body' => [
                        'Text' => [
                            'Data' => $email->body,
                            'Charset' => 'UTF-8',
                        ],
                    ],
                ],
            ]);
        } catch (AwsException $e) {
            throw new MailerException(
                $e->getAwsErrorMessage() ?? 'SES error',
                previous: $e
            );
        }
    }
}
