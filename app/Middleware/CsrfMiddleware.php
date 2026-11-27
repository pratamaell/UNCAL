<?php
declare(strict_types=1);
namespace App\Middleware;
use App\Contracts\MiddlewareInterface;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
final class CsrfMiddleware implements MiddlewareInterface
{
 public function handle(Request $request,callable $next):mixed{if(in_array($request->method(),['POST','PUT','PATCH','DELETE'],true)&&!Csrf::verify($request->input('_token'))&&!Csrf::verify($request->header('X-CSRF-Token')))return Response::html('Token formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.',419);return $next($request);}
}
