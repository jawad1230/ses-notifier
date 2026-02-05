<?php

namespace App\Command;

use App\Mail\Application\SendEmailUseCase;
use App\Mail\Domain\Email;
use App\Mail\Domain\EmailRecipient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:send-test-email',
    description: 'Send a test email via AWS SES'
)]
final class SendTestEmailCommand extends Command
{
    public function __construct(
        private readonly SendEmailUseCase $useCase
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = new Email(
            subject: 'SES PoC',
            body: 'Email sent via AWS SES + Symfony 7',
            recipients: [
                new EmailRecipient('THE_EMAIL'),
            ]
        );

        $this->useCase->execute($email);

        $output->writeln('<info>Email sent ✔</info>');

        return Command::SUCCESS;
    }
}
