<?php
/** Menu kurator AD-01 + Keluar. Dipakai dasbor mobile dan sidebar desktop. @var string $path */
$menu = [
    ['ikon-menu-klaim.svg', 'Verifikasi klaim', null],
    ['ikon-menu-kurasi.svg', 'Kurasi perubahan listing', null],
    ['ikon-menu-listing.svg', 'Kelola data listing', '/admin/listing'],
    ['ikon-menu-blocklist.svg', 'Blocklist kata ulasan', '/admin/blocklist'],
    ['ikon-menu-laporan.svg', 'Laporan agregat Kota Bogor', null],
];
$aktif = fn (string $url) => $path === $url || str_starts_with($path, $url . '/')
    || ($url === '/admin/listing' && preg_match('#^/admin/(wisata|umkm)#', $path));
?>
<nav class="menu-kartu" aria-label="Menu kurator">
    <?php foreach ($menu as [$ikon, $label, $url]): ?>
        <?php if ($url): ?>
            <a class="item-menu" href="<?= $url ?>" <?= $aktif($url) ? 'aria-current="page"' : '' ?>>
        <?php else: /* Fitur belum dibangun: tampil sesuai Figma tetapi tidak aktif. */ ?>
            <a class="item-menu" role="link" aria-disabled="true" title="Belum tersedia">
        <?php endif; ?>
            <img src="/assets/img/<?= $ikon ?>" width="24" height="24" alt="">
            <span><?= e($label) ?></span>
            <img src="/assets/img/ikon-chevron.svg" width="24" height="24" alt="">
        </a>
    <?php endforeach; ?>
</nav>
<form class="menu-kartu menu-keluar" method="post" action="/keluar">
    <?= App\Core\Csrf::field() ?>
    <button class="item-menu bahaya" type="submit">
        <img src="/assets/img/ikon-keluar.svg" width="24" height="24" alt="">
        <span>Keluar</span>
    </button>
</form>
