<?php

namespace App\Contracts;

/** Strategy: LogMailer saat pengembangan, SmtpMailer nanti. */
interface MailerInterface
{
    public function send(string $to, string $subject, string $body): bool;
}
