<?php
declare(strict_types=1);
namespace App\Middleware;
use App\Contracts\MiddlewareInterface;use App\Core\Auth;use App\Core\Request;use App\Core\Response;
final class RoleMiddleware implements MiddlewareInterface
{
 public function __construct(private array $roles=[]){ }
 public function handle(Request $request,callable $next):mixed{return Auth::check()&&in_array(Auth::role(),$this->roles,true)?$next($request):Response::html('Anda tidak memiliki akses ke halaman ini.',403);}
}
