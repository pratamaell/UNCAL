<?php

namespace App\Middleware;

use App\Contracts\MiddlewareInterface;
use App\Core\Csrf;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if ($request->method() === 'POST' && !Csrf::valid($request->input('_csrf'))) {
            throw new HttpException(419, 'Sesi formulir kedaluwarsa. Muat ulang halaman.');
        }
        return $next($request);
    }
}
