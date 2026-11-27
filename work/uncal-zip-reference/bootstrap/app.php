<?php

use App\Core\App;
use App\Core\Autoloader;
use App\Core\Env;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Autoloader.php';
(new Autoloader(BASE_PATH . '/app'))->register();

Env::load(BASE_PATH . '/.env');
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', Env::get('APP_DEBUG') ? '1' : '0');

/** Escape output untuk view. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$router = new Router();
require BASE_PATH . '/routes/web.php';

return new App($router, new View(BASE_PATH . '/views'));
