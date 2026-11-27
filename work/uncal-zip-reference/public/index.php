<?php

// Front controller: semua request masuk lewat file ini.
// Saat dijalankan dengan `php -S`, berkas statis (css, gambar) dilayani langsung.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$app = require dirname(__DIR__) . '/bootstrap/app.php';
App\Core\Session::start();
$app->run(App\Core\Request::capture());
