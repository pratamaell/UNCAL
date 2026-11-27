<?php
declare(strict_types=1);
namespace App\Core;
use App\Core\Exceptions\NotFoundException;
final class Router
{
    private array $routes=[]; private array $groupMiddleware=[];
    public function get(string $p,mixed $h,array $m=[]):void{$this->add('GET',$p,$h,$m);}
    public function post(string $p,mixed $h,array $m=[]):void{$this->add('POST',$p,$h,$m);}
    public function put(string $p,mixed $h,array $m=[]):void{$this->add('PUT',$p,$h,$m);}
    public function patch(string $p,mixed $h,array $m=[]):void{$this->add('PATCH',$p,$h,$m);}
    public function delete(string $p,mixed $h,array $m=[]):void{$this->add('DELETE',$p,$h,$m);}
    public function add(string $method,string $path,mixed $handler,array $middleware=[]):void{$this->routes[]=new Route(strtoupper($method),$path,$handler,[...$this->groupMiddleware,...$middleware]);}
    public function group(array $middleware,callable $callback):void{$old=$this->groupMiddleware;$this->groupMiddleware=[...$old,...$middleware];try{$callback($this);}finally{$this->groupMiddleware=$old;}}
    public function dispatch(Request $request):Response
    {
        foreach($this->routes as $route){
            $regex=preg_replace_callback('/\{([A-Za-z_][A-Za-z0-9_]*)(?::([^}]+))?\}/',static fn($m)=>'(?P<'.$m[1].'>'.($m[2]??'[^/]+').')',$route->pattern);
            if($route->method!==$request->method()||!preg_match('#^'.$regex.'/?$#',$request->path(),$matches))continue;
            $params=array_values(array_filter($matches,'is_string',ARRAY_FILTER_USE_KEY));$h=$route->handler;
            $endpoint=fn(Request $r):mixed => is_array($h)&&isset($h[0],$h[1])&&is_string($h[0])&&is_string($h[1])?$this->invoke($h,$r,$params):$h($r,...$params);
            $next=$endpoint;
            foreach(array_reverse($route->middleware) as $middleware){$downstream=$next;$next=static function(Request $r)use($middleware,$downstream):mixed{$instance=is_string($middleware)?new $middleware():$middleware;return $instance->handle($r,$downstream);};}
            $result=$next($request);
            return $result instanceof Response?$result:Response::html((string)$result);
        }
        throw new NotFoundException('Halaman tidak ditemukan.');
    }
    private function invoke(array $handler,Request $request,array $params):mixed{[$class,$method]=$handler;return(new $class())->$method($request,...$params);}
}
