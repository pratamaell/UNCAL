<?php
declare(strict_types=1);
namespace App\Middleware;
use App\Contracts\MiddlewareInterface;use App\Core\Auth;use App\Core\Database;use App\Core\Request;use App\Core\Response;
final class AuthMiddleware implements MiddlewareInterface{public function handle(Request $request,callable $next):mixed{if(!Auth::check())return Response::redirect('/masuk');$q=Database::connection()->prepare("SELECT status FROM users WHERE id_user=:id");$q->execute(['id'=>Auth::id()]);if($q->fetchColumn()!=='aktif'){Auth::logout();return Response::redirect('/masuk');}return$next($request);}}
