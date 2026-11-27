<?php
declare(strict_types=1);

use App\Controllers\Pengelola\CrowdController;
use App\Controllers\Pengelola\AksesListingController;
use App\Controllers\Pengelola\AksesListingEvidenceController;
use App\Controllers\Pengelola\DashboardController;
use App\Controllers\Pengelola\EditListingController;
use App\Controllers\Pengelola\ListingController;
use App\Controllers\Pengelola\StatistikController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\EmailVerifiedMiddleware;
use App\Middleware\RoleMiddleware;

return static function(Router $router):void{
    $pengelola=[new AuthMiddleware(),new EmailVerifiedMiddleware(),new RoleMiddleware(['pengelola','admin'])];
    $router->get('/pengelola',[DashboardController::class,'index'],$pengelola);
    $router->get('/pengelola/listing',[ListingController::class,'index'],$pengelola);
    $router->get('/pengelola/listing/baru',[ListingController::class,'createForm'],$pengelola);
    $router->post('/pengelola/listing/baru',[ListingController::class,'create'],[...$pengelola,new CsrfMiddleware()]);
    $router->post('/pengelola/listing/{type:wisata|umkm}/{id:\\d+}/hapus',[ListingController::class,'delete'],[new AuthMiddleware(),new EmailVerifiedMiddleware(),new RoleMiddleware(['pengelola']),new CsrfMiddleware()]);
    $router->get('/pengelola/listing/{type:wisata|umkm}/{id:\\d+}',[EditListingController::class,'edit'],$pengelola);
    $router->post('/pengelola/listing/{type:wisata|umkm}/{id:\\d+}',[EditListingController::class,'update'],[...$pengelola,new CsrfMiddleware()]);
    $router->get('/pengelola/akses-listing',[AksesListingController::class,'index'],$pengelola);
    $router->post('/pengelola/akses-listing',[AksesListingController::class,'submit'],[...$pengelola,new CsrfMiddleware()]);
    $router->get('/pengelola/akses-listing/{requestId:\\d+}/bukti',[AksesListingEvidenceController::class,'show'],$pengelola);
    $router->get('/pengelola/keramaian',[CrowdController::class,'index'],$pengelola);
    $router->post('/pengelola/keramaian/{type:wisata|umkm}/{id:\\d+}',[CrowdController::class,'update'],[...$pengelola,new CsrfMiddleware()]);
    $router->get('/pengelola/statistik/{type:wisata|umkm}/{id:\\d+}',[StatistikController::class,'detail'],$pengelola);
};
