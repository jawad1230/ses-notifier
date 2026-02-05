<?php

namespace App\Command;

use App\Mail\Application\DispatchEmailBatchUseCase;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:send-test-email-async',
    description: 'Send test emails asynchronously via Messenger + AWS SES'
)]
final class SendTestEmailAsyncCommand extends Command
{
    public function __construct(
        private readonly DispatchEmailBatchUseCase $useCase
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->useCase->execute(
            subject: 'SES PoC (async)',
            body: 'Email sent asynchronously via Symfony Messenger + AWS SES',
            recipients: [
                'FIRST_EMAIL',
                'SECOND_EMAIL',
            ]
        );

        $output->writeln('<info>Emails dispatched asynchronously ✔</info>');

        return Command::SUCCESS;
    }
}
