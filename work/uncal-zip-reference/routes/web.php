<?php

/** @var App\Core\Router $router */

use App\Controllers\Admin\BlocklistController;
use App\Controllers\Admin\DasborController;
use App\Controllers\Admin\KelolaListingController;
use App\Controllers\Admin\UmkmController;
use App\Controllers\Admin\WisataController;
use App\Controllers\AuthController;
use App\Controllers\BerandaController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

$router->get('/', [BerandaController::class, 'pembuka']);
$router->get('/jelajah', [BerandaController::class, 'index']);
$router->get('/wisata/{id}', [BerandaController::class, 'detailWisata']);

$router->get('/masuk', [AuthController::class, 'formMasuk']);
$router->post('/masuk', [AuthController::class, 'masuk'], [CsrfMiddleware::class]);
$router->post('/keluar', [AuthController::class, 'keluar'], [CsrfMiddleware::class, AuthMiddleware::class]);

// Area Admin: CRUD tempat wisata, UMKM (UC-10) dan kata blocklist (UC-13)
$admin = [CsrfMiddleware::class, AuthMiddleware::class, AdminMiddleware::class];
foreach (['wisata' => WisataController::class, 'umkm' => UmkmController::class, 'blocklist' => BlocklistController::class] as $slug => $controller) {
    $router->get("/admin/$slug", [$controller, 'index'], $admin);
    $router->get("/admin/$slug/tambah", [$controller, 'create'], $admin);
    $router->post("/admin/$slug", [$controller, 'store'], $admin);
    $router->get("/admin/$slug/{id}/ubah", [$controller, 'edit'], $admin);
    $router->post("/admin/$slug/{id}", [$controller, 'update'], $admin);
    $router->post("/admin/$slug/{id}/hapus", [$controller, 'destroy'], $admin);
}
$router->get('/admin', [DasborController::class, 'index'], $admin);
$router->get('/admin/listing', [KelolaListingController::class, 'index'], $admin);
$router->get('/admin/listing/tambah', [KelolaListingController::class, 'pilihTambah'], $admin);
