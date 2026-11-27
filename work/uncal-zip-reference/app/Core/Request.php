<?php

namespace App\Core;

final class Request
{
    private array $params = [];

    public function __construct(
        private string $method,
        private string $path,
        private array $query,
        private array $body,
        private array $files,
        private array $server,
    ) {}

    public static function capture(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), rtrim($path, '/') ?: '/', $_GET, $_POST, $_FILES, $_SERVER);
    }

    public function method(): string { return $this->method; }
    public function path(): string { return $this->path; }
    public function input(string $key, mixed $default = null): mixed { return $this->body[$key] ?? $this->query[$key] ?? $default; }
    public function all(): array { return array_merge($this->query, $this->body); }
    public function file(string $key): ?array { return $this->files[$key] ?? null; }
    public function userAgent(): string { return $this->server['HTTP_USER_AGENT'] ?? ''; }
    public function param(string $key): ?string { return $this->params[$key] ?? null; }
    public function setParams(array $params): void { $this->params = $params; }
}
