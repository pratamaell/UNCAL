<?php
/**
 * AD-05 isi: cari, chip jenis, jumlah, daftar item, tombol tambah.
 * @var App\Models\Listing[] $listing @var string $jenis @var string $cari @var int $tayang @var int $menunggu @var string $tambah
 */
$chips = ['' => 'Semua', 'wisata' => 'Wisata', 'umkm' => 'UMKM'];
?>
<form class="kolom-cari" method="get" action="/admin/listing" role="search">
    <img src="/assets/img/ikon-cari.svg" width="24" height="24" alt="">
    <?php if ($jenis): ?><input type="hidden" name="jenis" value="<?= e($jenis) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama listing" aria-label="Cari nama listing">
    <button class="tombol-ikon" type="submit" aria-label="Cari"><img src="/assets/img/ikon-filter.svg" width="24" height="24" alt=""></button>
</form>
<nav class="chips" aria-label="Jenis listing">
    <?php foreach ($chips as $j => $label):
        $q = array_filter(['jenis' => $j, 'q' => $cari]); ?>
        <a class="chip" href="/admin/listing<?= $q ? '?' . e(http_build_query($q)) : '' ?>" <?= $j === $jenis ? 'aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
</nav>
<p class="t-keterangan"><?= $tayang ?> listing tayang · <?= $menunggu ?> menunggu</p>
<?php if (!$listing): ?>
    <p class="t-body">Tidak ada listing<?= $cari !== '' ? ' untuk "' . e($cari) . '"' : '' ?>.</p>
<?php endif; ?>
<?php foreach ($listing as $l):
    $meta = ($l->jenis() === 'umkm' ? 'UMKM' : ($l->namaKategori() ?? 'Wisata')) . ' · ' . $l->kecamatan; ?>
    <a class="item-listing" href="/admin/<?= $l->jenis() ?>/<?= $l->id() ?>/ubah">
        <?php if ($foto = $l->foto()): ?>
            <img class="item-foto" src="<?= e($foto) ?>" width="64" height="64" alt="">
        <?php else: ?>
            <span class="item-foto kosong" aria-hidden="true"><img src="/assets/img/ikon-menu-listing.svg" width="28" height="28" alt=""></span>
        <?php endif; ?>
        <span class="item-info">
            <span class="nama"><?= e($l->nama()) ?></span>
            <span class="meta"><?= e($meta) ?></span>
            <?php if ($l->terverifikasi()): ?>
                <span class="badge badge-tayang"><img src="/assets/img/ikon-tayang.svg" width="16" height="16" alt="">Tayang</span>
            <?php else: ?>
                <span class="badge badge-belum"><img src="/assets/img/ikon-belum-verif.svg" width="16" height="16" alt="">Belum terverifikasi</span>
            <?php endif; ?>
        </span>
        <span class="tombol-ikon chevron" aria-hidden="true"><img src="/assets/img/ikon-lanjut.svg" width="24" height="24" alt=""></span>
    </a>
<?php endforeach; ?>
<a class="tombol tombol-penuh" href="<?= e($tambah) ?>"><img src="/assets/img/ikon-tambah-putih.svg" width="20" height="20" alt="">Tambah listing</a>
