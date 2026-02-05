<?php

namespace App\Mail\Message;

use App\Mail\Application\SendEmailUseCase;
use App\Mail\Message\SendEmailMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendEmailMessageHandler
{
    public function __construct(
        private SendEmailUseCase $useCase
    ) {}

    public function __invoke(SendEmailMessage $message): void
    {
        $this->useCase->execute($message->email);
    }
}
