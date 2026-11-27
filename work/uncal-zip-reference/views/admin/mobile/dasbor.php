<header class="topbar-app merek">
    <h1>UNCAL Kurator</h1>
    <a class="tombol-ikon" href="/jelajah" aria-label="Buka tampilan wisatawan"><img src="/assets/img/ikon-bagikan.svg" width="24" height="24" alt=""></a>
</header>
<div class="konten jarak-24">
    <?php if (!empty($pesan)): ?><p class="banner-umpan" role="status"><?= e($pesan) ?></p><?php endif; ?>
    <?php require __DIR__ . '/../_dasbor.php'; ?>
    <?php require __DIR__ . '/../_menu.php'; ?>
</div>
