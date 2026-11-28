<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;
$e=View::escape(...);
$title=$title??'UNCAL';
$success=Session::pullFlash('success');
$error=Session::pullFlash('error');
$role=Auth::role();
$unreadNotifications=Auth::check()?(new \App\Services\NotifikasiService())->unreadCount((int)Auth::id()):0;
$requestPath=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
$isOnboarding=$requestPath==='/onboarding';
$showNavigation=!$isOnboarding&&!in_array($requestPath,['/masuk','/daftar','/lupa-sandi','/atur-sandi'],true);
$navItems=$role==='admin'
    ?[['Dasbor','/admin','lucide-house.svg'],['Katalog','/admin/listing','ikon-menu-listing.svg'],['Kategori','/admin/kategori','lucide-tags.svg'],['Moderasi kata','/admin/blocklist','ikon-menu-blocklist.svg'],['Laporan','/admin/laporan-agregat','ikon-menu-laporan.svg'],['Profil','/profil','lucide-user-round.svg']]
    :($role==='pengelola'
        ?[['Dasbor','/pengelola','lucide-house.svg'],['Listing Saya','/pengelola/listing','ikon-menu-listing.svg'],['Akses listing','/pengelola/akses-listing','lucide-key-round.svg'],['Profil','/profil','lucide-user-round.svg']]
        :($role==='wisatawan'
            ?[['Beranda','/','lucide-house.svg'],['Jelajah','/jelajah','lucide-search.svg'],['Favorit','/favorit','lucide-heart.svg'],['Profil','/profil','lucide-user-round.svg']]
            :[['Beranda','/','lucide-house.svg'],['Jelajah','/jelajah','lucide-search.svg'],['Masuk','/masuk','lucide-user-round.svg'],['Daftar','/daftar','lucide-plus.svg']]));
$activeFor=static fn(string $href):bool=>($requestPath===$href)||(!in_array($href,['/','/admin','/pengelola'],true)&&str_starts_with($requestPath,rtrim($href,'/').'/'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#1b4332">
    <link rel="icon" type="image/svg+xml" href="/assets/img/logo-uncal.svg">
    <title><?= $e($title) ?> · UNCAL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/uncal-reference.css">
    <link rel="stylesheet" href="/assets/css/uncal-compat.css">
    <script defer src="/assets/js/app.js"></script>
    <script defer src="/assets/js/notifications.js"></script>
</head>
<body class="uncal-app<?= in_array($role,['admin','pengelola'],true)?' uncal-'.$role:'' ?><?= in_array($requestPath,['/masuk','/daftar','/lupa-sandi','/atur-sandi'],true)?' uncal-auth':'' ?><?= $requestPath==='/jelajah'?' uncal-browse':'' ?><?= $isOnboarding?' uncal-onboarding':'' ?>">
<div class="app-shell">
    <?php if($showNavigation): ?>
    <aside class="app-sidebar" id="appSidebar" aria-label="Menu utama">
        <a class="sidebar-brand" href="/" aria-label="UNCAL beranda"><img src="/assets/img/logo-uncal.svg" alt=""><span>UNCAL</span></a>
        <span class="sidebar-caption">MENU</span>
        <nav class="sidebar-links">
            <?php foreach($navItems as [$label,$href,$icon]): ?><a class="sidebar-link" href="<?= $e($href) ?>" <?= $activeFor($href)?'aria-current="page"':'' ?> aria-label="<?= $e($label) ?>" title="<?= $e($label) ?>"><img src="/assets/img/<?= $e($icon) ?>" alt=""><span><?= $e($label) ?></span></a><?php endforeach; ?>
        </nav>
        <div class="sidebar-spacer"></div>
        <?php if(Auth::check()): ?>
        <form class="sidebar-logout" action="/keluar" method="post"><?= Csrf::field() ?><button class="sidebar-link" type="submit" aria-label="Keluar" title="Keluar"><img src="/assets/img/lucide-log-out.svg" alt=""><span>Keluar</span></button></form>
        <?php endif; ?>
    </aside>
    <?php endif; ?>
    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-inner">
                <?php if($showNavigation): ?><button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="appSidebar" aria-expanded="false" aria-label="Buka menu samping"><span></span><span></span><span></span></button><?php endif; ?>
                <a class="topbar-brand" href="/" aria-label="UNCAL beranda"><img src="/assets/img/logo-uncal.svg" alt=""><span>UNCAL</span></a>
                <div class="topbar-page-title"><?= $e($title) ?></div>
                <div class="topbar-actions">
                    <?php if(Auth::check()): ?>
                        <a class="topbar-icon<?= $unreadNotifications>0?' has-unread':'' ?>" href="/notifikasi" data-notification-bell data-count-url="/notifikasi/belum-dibaca" aria-label="Notifikasi<?= $unreadNotifications>0?', '.$unreadNotifications.' belum dibaca':'' ?>" title="<?= $unreadNotifications>0?$unreadNotifications.' notifikasi belum dibaca':'Notifikasi' ?>"><img src="/assets/img/lucide-bell.svg" alt=""><span class="notification-count" data-notification-count aria-hidden="true"<?= $unreadNotifications>0?'':' hidden' ?>><?= $unreadNotifications>99?'99+':$unreadNotifications ?></span></a>
                        <a class="topbar-account" href="/profil"><?= $e(Session::get('nama','Akun')) ?></a>
                    <?php else: ?><a class="topbar-signin" href="/masuk">Masuk</a><a class="topbar-register" href="/daftar">Daftar</a><?php endif; ?>
                </div>
            </div>
        </header>
        <?php if($success||$error): ?><div class="flash-stack" aria-live="polite" aria-relevant="additions text">
            <?php foreach([['message'=>$success,'type'=>'success'],['message'=>$error,'type'=>'error']] as $flash): if(!$flash['message'])continue; $isError=$flash['type']==='error'; ?>
            <section class="flash-toast<?= $isError?' is-error':'' ?>" role="<?= $isError?'alert':'status' ?>" data-toast>
                <span class="flash-toast-icon" aria-hidden="true"><?php if($isError): ?><svg viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 3.5h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><?php else: ?><svg viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.3 4.3L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?php endif; ?></span>
                <span class="flash-toast-copy"><strong><?= $isError?'Belum berhasil':'Berhasil' ?></strong><span><?= $e($flash['message']) ?></span></span>
                <button class="flash-toast-close" type="button" data-toast-close aria-label="Tutup pemberitahuan">×</button>
                <span class="flash-toast-progress" aria-hidden="true"></span>
            </section><?php endforeach; ?>
        </div><?php endif; ?>
        <?php if($showNavigation): ?><nav class="mobile-nav nav-bawah" aria-label="Navigasi utama"><?php foreach($navItems as [$label,$href,$icon]): ?><a href="<?= $e($href) ?>" <?= $activeFor($href)?'aria-current="page"':'' ?>><img src="/assets/img/<?= $e($icon) ?>" alt=""><span><?= $e($label) ?></span></a><?php endforeach; ?></nav><?php endif; ?>
