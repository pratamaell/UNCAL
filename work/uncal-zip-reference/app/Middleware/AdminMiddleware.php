<?php

namespace App\Middleware;

use App\Contracts\MiddlewareInterface;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

final class AdminMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $user = User::current();
        if (!$user || !$user->isAdmin()) {
            throw new HttpException(403, 'Halaman ini hanya untuk Admin.');
        }
        return $next($request);
    }
}
