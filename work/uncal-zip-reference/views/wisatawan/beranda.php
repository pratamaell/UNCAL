<?php
/**
 * W-01 Beranda.
 * @var App\Models\TempatWisata[] $wisata @var App\Models\TempatWisata[] $alam @var App\Models\Umkm[] $umkm
 * @var ?string $namaPengguna @var string $cari @var string $kategori
 */
$kartu = fn ($l, $varian) => require __DIR__ . '/_kartu.php';
$chips = ['Alam' => 'alam', 'Buatan' => 'buatan', 'Religi/Budaya' => 'religi', 'Kuliner Khas' => 'kuliner'];
$populer = $wisata[0] ?? null;
?>
<header class="topbar-app merek"><h1>UNCAL</h1></header>
<main class="konten jarak-24 beranda">
    <div class="judul-layar">
        <p class="t-judul-1">Halo<?= $namaPengguna ? ', ' . e(explode(' ', $namaPengguna)[0]) : '' ?></p>
        <p class="t-body">Mau ke mana hari ini?</p>
    </div>

    <form class="kolom-cari" method="get" action="/jelajah" role="search">
        <img src="/assets/img/ikon-cari.svg" width="24" height="24" alt="">
        <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari tempat wisata atau UMKM" aria-label="Cari tempat wisata atau UMKM">
        <button class="tombol-ikon" type="submit" aria-label="Cari"><img src="/assets/img/ikon-filter.svg" width="24" height="24" alt=""></button>
    </form>

    <nav class="chips gulir" aria-label="Kategori">
        <?php foreach ($chips as $nama => $ikon):
            $q = array_filter(['q' => $cari, 'kategori' => $kategori === $nama ? '' : $nama]); ?>
            <a class="chip" href="/jelajah<?= $q ? '?' . e(http_build_query($q)) : '' ?>" <?= $kategori === $nama ? 'aria-current="page"' : '' ?>>
                <img src="/assets/img/ikon-<?= $ikon ?>.svg" width="20" height="20" alt=""><?= e($nama) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$wisata && !$umkm): ?>
        <p class="t-body">Tidak ada hasil<?= $cari !== '' ? ' untuk "' . e($cari) . '"' : '' ?>.</p>
    <?php endif; ?>

    <?php if ($populer): ?>
    <section class="seksi-beranda">
        <h2 class="judul-seksi t-judul-2">Terpopuler minggu ini</h2>
        <?php $kartu($populer, 'besar'); ?>
    </section>
    <?php endif; ?>

    <?php if (count($wisata) > 1): ?>
    <section class="seksi-beranda">
        <h2 class="judul-seksi t-judul-2">Rekomendasi untuk kamu</h2>
        <div class="gulir-kartu">
            <?php foreach (array_slice($wisata, 1) as $w) { $kartu($w, 'kecil'); } ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($alam): ?>
    <section class="seksi-beranda">
        <h2 class="judul-seksi t-judul-2">Alam hari ini</h2>
        <?php foreach ($alam as $w) { $kartu($w, 'baris'); } ?>
    </section>
    <?php endif; ?>

    <?php if ($umkm): ?>
    <section class="seksi-beranda">
        <h2 class="judul-seksi t-judul-2">UMKM lokal pilihan</h2>
        <div class="gulir-kartu">
            <?php foreach ($umkm as $u) { $kartu($u, 'kecil'); } ?>
        </div>
    </section>
    <?php endif; ?>
</main>
<nav class="nav-bawah" aria-label="Navigasi utama">
    <a href="/jelajah" aria-current="page"><img src="/assets/img/ikon-nav-beranda.svg" width="24" height="24" alt="">Beranda</a>
    <span aria-disabled="true"><img src="/assets/img/ikon-nav-favorit.svg" width="24" height="24" alt="">Favorit</span>
    <span aria-disabled="true"><img src="/assets/img/ikon-nav-profil.svg" width="24" height="24" alt="">Profil</span>
</nav>
