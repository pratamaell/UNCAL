<?php
declare(strict_types=1);
return [
    'driver' => 'pgsql',
    'host' => \App\Core\Env::get('DB_HOST', '127.0.0.1'),
    'port' => \App\Core\Env::get('DB_PORT', '5432'),
    'database' => \App\Core\Env::get('DB_DATABASE', 'uncal'),
    'username' => \App\Core\Env::get('DB_USERNAME', 'postgres'),
    'password' => \App\Core\Env::get('DB_PASSWORD', ''),
    'sslmode' => \App\Core\Env::get('DB_SSLMODE', 'prefer'),
    'charset' => 'utf8',
];
