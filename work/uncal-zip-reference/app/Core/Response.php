<?php

namespace App\Core;

final class Response
{
    public function __construct(private string $body = '', private int $status = 200, private array $headers = []) {}

    public static function redirect(string $to): self
    {
        return new self('', 302, ['Location' => $to]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $this->body;
    }
}
