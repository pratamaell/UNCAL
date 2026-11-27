<?php

namespace App\Middleware;

use App\Contracts\MiddlewareInterface;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** Wajib login (BR-06). */
final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (!Session::get('user_id')) {
            Session::flash('pesan', 'Masuk dulu untuk memakai fitur ini.');
            return Response::redirect('/masuk');
        }
        return $next($request);
    }
}
