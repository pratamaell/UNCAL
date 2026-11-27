<?php
declare(strict_types=1);
use App\Controllers\Admin\AdminController;
use App\Controllers\Admin\AdminListingController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Pengelola\AksesListingEvidenceController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;

return static function(Router $router):void{
    $roles=[new AuthMiddleware(),new RoleMiddleware(['admin'])];$write=[...$roles,new CsrfMiddleware()];
    $router->get('/admin',[AdminController::class,'index'],$roles);
    $router->get('/admin/dashboard/stats',[AdminController::class,'liveStats'],$roles);
    $router->get('/admin/listing',[AdminListingController::class,'index'],$roles);
    $router->get('/admin/laporan-agregat',[ReportController::class,'index'],$roles);
    $router->get('/admin/laporan-agregat/ekspor',[ReportController::class,'export'],$roles);
    $router->get('/admin/riwayat',[AuditController::class,'index'],$roles);
    $router->get('/admin/akses-listing/{requestId:\\d+}/bukti',[AksesListingEvidenceController::class,'show'],$roles);
    $router->post('/admin/akses-listing/{requestId:\\d+}',[AdminController::class,'listingAccess'],$write);
    $router->get('/admin/blocklist',[AdminController::class,'blocklist'],$roles);
    $router->post('/admin/blocklist',[AdminController::class,'addBlocklist'],$write);
    $router->post('/admin/blocklist/{id:\\d+}',[AdminController::class,'toggleBlocklist'],$write);
    $router->post('/admin/listing/{type:wisata|umkm}/{id:\\d+}',[AdminController::class,'verify'],$write);
    $router->post('/admin/ulasan/{id:\\d+}',[AdminController::class,'review'],$write);
    $router->post('/admin/revisi/{revisionId:\\d+}',[AdminController::class,'revision'],$write);
    $router->post('/admin/laporan/{reportId:\\d+}',[AdminController::class,'report'],$write);
    $router->post('/admin/laporan-listing/{reportId:\\d+}',[AdminController::class,'listingReport'],$write);
};
