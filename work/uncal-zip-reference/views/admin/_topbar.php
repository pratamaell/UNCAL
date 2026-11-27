<?php
/**
 * Top Bar AD-xx: tombol kembali (hanya mobile; desktop punya sidebar), judul, aksi kanan opsional.
 * @var string $judul @var string $device @var ?string $kembali @var ?array $aksiKanan [url, ikon, label]
 */
?>
<header class="topbar-app">
    <?php if ($device === 'mobile' && !empty($kembali)): ?>
        <a class="tombol-ikon" href="<?= e($kembali) ?>" aria-label="Kembali"><img src="/assets/img/ikon-kembali.svg" width="24" height="24" alt=""></a>
    <?php endif; ?>
    <h1><?= e($judul) ?></h1>
    <?php if (!empty($aksiKanan)): ?>
        <a class="tombol-ikon" href="<?= e($aksiKanan[0]) ?>" aria-label="<?= e($aksiKanan[2]) ?>"><img src="/assets/img/<?= $aksiKanan[1] ?>" width="24" height="24" alt=""></a>
    <?php endif; ?>
</header>
<?php if (!empty($pesan)): ?>
    <div class="konten-pesan"><p class="banner-umpan" role="status"><?= e($pesan) ?></p></div>
<?php endif; ?>
