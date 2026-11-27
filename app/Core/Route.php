<?php
declare(strict_types=1);
namespace App\Core;
final class Route
{
    public function __construct(public readonly string $method,public readonly string $pattern,public readonly mixed $handler,public readonly array $middleware=[]){ }
}
