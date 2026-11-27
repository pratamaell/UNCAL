<?php

namespace App\Mail;

use App\Contracts\MailerInterface;

final class LogMailer implements MailerInterface
{
    public function __construct(private string $logFile) {}

    public function send(string $to, string $subject, string $body): bool
    {
        $entry = sprintf("[%s] To: %s\nSubject: %s\n%s\n\n", date('c'), $to, $subject, $body);
        return file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX) !== false;
    }
}
