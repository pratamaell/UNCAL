<?php

namespace App\Contracts;

use App\Core\Request;
use App\Core\Response;

interface MiddlewareInterface
{
    /** @param callable(Request): Response $next */
    public function handle(Request $request, callable $next): Response;
}
