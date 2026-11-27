<?php
declare(strict_types=1);
namespace App\Middleware;
use App\Contracts\MiddlewareInterface;use App\Core\Auth;use App\Core\Database;use App\Core\Request;use App\Core\Response;
final class EmailVerifiedMiddleware implements MiddlewareInterface{public function handle(Request $request,callable $next):mixed{$q=Database::connection()->prepare('SELECT email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);return$q->fetchColumn()? $next($request):Response::redirect('/verifikasi');}}
