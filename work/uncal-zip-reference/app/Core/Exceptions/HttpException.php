<?php

namespace App\Core\Exceptions;

class HttpException extends \RuntimeException
{
    public function __construct(private int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }

    public function status(): int { return $this->status; }
}
