<?php

namespace App\Mail\Domain;

interface MailerInterface
{
    public function send(Email $email): void;
}
