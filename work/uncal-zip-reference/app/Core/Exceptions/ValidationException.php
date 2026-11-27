<?php

namespace App\Core\Exceptions;

final class ValidationException extends \RuntimeException
{
    public function __construct(public readonly array $errors, public readonly array $old)
    {
        parent::__construct('Data tidak valid');
    }
}
