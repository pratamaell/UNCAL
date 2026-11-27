<?php
declare(strict_types=1);
use App\Core\App;
use App\Core\Request;
if (PHP_SAPI === 'cli-server') {
    $staticPath = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (is_file($staticPath)) return false;
}
// Baseline browser security headers for every dynamic response.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store, private');
require dirname(__DIR__) . '/bootstrap/app.php';
(new App())->run(Request::capture());
