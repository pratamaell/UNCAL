<?php

namespace App\Core;

/**
 * Autoloader gaya PSR-4 tanpa Composer: App\Core\Router -> app/Core/Router.php
 */
final class Autoloader
{
    public function __construct(private string $baseDir, private string $prefix = 'App\\') {}

    public function register(): void
    {
        spl_autoload_register(function (string $class): void {
            if (!str_starts_with($class, $this->prefix)) {
                return;
            }
            $relative = substr($class, strlen($this->prefix));
            $file = $this->baseDir . '/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }
}
