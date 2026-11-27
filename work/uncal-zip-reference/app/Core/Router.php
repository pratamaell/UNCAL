<?php

namespace App\Core;

use App\Contracts\MiddlewareInterface;
use App\Core\Exceptions\NotFoundException;

/**
 * Router gaya Laravel: $router->get('/listing/{id}', [ListingController::class, 'show'], [Auth::class]).
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $action, array $middleware = []): void
    {
        $this->add('GET', $path, $action, $middleware);
    }

    public function post(string $path, array $action, array $middleware = []): void
    {
        $this->add('POST', $path, $action, $middleware);
    }

    private function add(string $method, string $path, array $action, array $middleware): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[$method][] = compact('pattern', 'action', 'middleware');
    }

    public function dispatch(Request $request, View $view): Response
    {
        foreach ($this->routes[$request->method()] ?? [] as $route) {
            if (!preg_match($route['pattern'], $request->path(), $match)) {
                continue;
            }
            $request->setParams(array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $method] = $route['action'];
            $controller = new $class($view);

            // Rantai middleware (Chain of Responsibility); controller adalah ujung rantai.
            $next = fn (Request $r): Response => $controller->$method($r);
            foreach (array_reverse($route['middleware']) as $middlewareClass) {
                /** @var MiddlewareInterface $middleware */
                $middleware = new $middlewareClass();
                $next = fn (Request $r): Response => $middleware->handle($r, $next);
            }
            return $next($request);
        }
        throw new NotFoundException();
    }
}
