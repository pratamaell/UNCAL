<?php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Env::load(BASE_PATH . '/.env');
$config = require BASE_PATH . '/config/app.php';
date_default_timezone_set($config['timezone'] ?? 'Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', ($config['debug'] ?? false) ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir(BASE_PATH . '/storage/logs')) mkdir(BASE_PATH . '/storage/logs', 0750, true);
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
$sessionPath = BASE_PATH . '/storage/sessions';
if (!is_dir($sessionPath)) mkdir($sessionPath, 0750, true);
ini_set('session.save_path', $sessionPath);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('uncal_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
set_exception_handler(static function (Throwable $e) use ($config): void {
    error_log((string)$e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, (string)$e . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    try {
        header('Content-Type: text/html; charset=UTF-8');
        echo \App\Core\View::render('errors/500',['debugException'=>($config['debug']??false)?$e:null]);
    } catch (Throwable $renderError) {
        error_log((string)$renderError);
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Gangguan sementara · UNCAL</title><body><h1>UNCAL sedang mengalami gangguan</h1><p>Coba muat ulang beberapa saat lagi.</p><a href="/">Ke beranda</a></body></html>';
    }
});
