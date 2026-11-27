<?php
declare(strict_types=1);
namespace App\Core\Exceptions;
use RuntimeException;
final class ValidationException extends RuntimeException
{
    public function __construct(private array $errors,string $message='Data tidak valid.'){parent::__construct($message);}
    public function errors():array{return $this->errors;}
}
