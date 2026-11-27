<?php
/**
 * D-0x Detail listing wisata.
 * @var App\Models\TempatWisata $listing @var ?array $keramaian
 * @var App\Models\Umkm[] $umkmSekitar @var App\Models\TempatWisata[] $serupa
 */
$kartu = fn ($l, $varian) => require __DIR__ . '/_kartu.php';
$foto = $listing->foto();
$fasilitas = array_filter(array_map('trim', explode(',', (string) $listing->fasilitas)));
$infoKosong = 'Belum ada data dari pengelola';
$rute = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($listing->latitude . ',' . $listing->longitude);
$badgeKeramaian = ['sepi' => 'badge-tayang', 'normal' => 'badge-normal', 'padat' => 'badge-belum'];
?>
<div class="foto-utama">
    <?php if ($foto): ?>
        <img src="<?= e($foto) ?>" alt="Foto <?= e($listing->nama()) ?>">
    <?php else: ?>
        <span class="foto-kosong"><img src="/assets/img/ikon-alam.svg" width="48" height="48" alt=""></span>
    <?php endif; ?>
    <div class="aksi-foto">
        <a class="tombol-bulat" href="/jelajah" aria-label="Kembali"><img src="/assets/img/ikon-kembali-detail.svg" width="24" height="24" alt=""></a>
        <span class="pengisi"></span>
        <span class="tombol-bulat" aria-hidden="true"><img src="/assets/img/ikon-bagikan-detail.svg" width="24" height="24" alt=""></span>
        <span class="tombol-bulat" aria-hidden="true"><img src="/assets/img/ikon-favorit-detail.svg" width="24" height="24" alt=""></span>
    </div>
</div>

<main class="konten-detail">
    <div class="kepala-listing">
        <div class="baris-badge">
            <?php if ($listing->terverifikasi()): ?>
                <span class="badge badge-tayang"><img src="/assets/img/ikon-terverifikasi.svg" width="16" height="16" alt="">Terverifikasi</span>
            <?php endif; ?>
            <?php if ($listing->jam_operasional): ?>
                <span class="badge badge-tayang"><img src="/assets/img/ikon-jam.svg" width="16" height="16" alt=""><?= e($listing->jam_operasional) ?></span>
            <?php endif; ?>
        </div>
        <h1 class="t-display"><?= e($listing->nama()) ?></h1>
        <p class="lokasi"><img src="/assets/img/ikon-lokasi.svg" width="16" height="16" alt=""><span><?= e($listing->alamat) ?>, <?= e($listing->kecamatan) ?>, Kota Bogor</span></p>
        <?php if (!$foto): ?><p class="t-keterangan">Foto belum tersedia</p><?php endif; ?>
    </div>

    <?php if ($keramaian): ?>
    <section class="seksi-detail">
        <h2 class="t-judul-2">Keramaian saat ini</h2>
        <p class="baris-status">
            <span class="badge <?= $badgeKeramaian[$keramaian['status']] ?>"><img src="/assets/img/ikon-normal.svg" width="16" height="16" alt=""><?= e(ucfirst($keramaian['status'])) ?></span>
            <span class="t-keterangan">Diperbarui <?= e(date('d/m/Y H.i', strtotime($keramaian['created_at']))) ?></span>
        </p>
    </section>
    <?php endif; ?>

    <dl class="info-utama">
        <?php foreach ([
            ['jam-info', 'Jam operasional', $listing->jam_operasional],
            ['tiket', 'Harga tiket masuk', $listing->harga_tiket === null ? null : $listing->harga()],
            ['halal', 'Status halal', $listing->status_halal],
            ['ibadah', 'Tempat ibadah', $listing->tempat_ibadah],
        ] as [$ikon, $label, $nilai]): ?>
            <div class="baris-info">
                <img src="/assets/img/ikon-<?= $ikon ?>.svg" width="24" height="24" alt="">
                <div><dt class="t-keterangan"><?= $label ?></dt><dd class="t-tebal"><?= e($nilai ?: $infoKosong) ?></dd></div>
            </div>
        <?php endforeach; ?>
    </dl>

    <section class="seksi-detail tentang">
        <h2 class="t-judul-2">Tentang tempat ini</h2>
        <p class="t-body-besar"><?= e($listing->tampil('deskripsi')) ?></p>
    </section>

    <section class="seksi-detail">
        <h2 class="t-judul-2">Edukasi dan kode etik</h2>
        <ul class="kode-etik">
            <li>Jejak minimal: tetap di jalur yang tersedia.</li>
            <li>Hormati satwa: jangan memberi makan atau mengganggu.</li>
            <li>Sampah dibawa pulang.</li>
            <li>Hormati adat dan aturan setempat.</li>
        </ul>
    </section>

    <?php if ($fasilitas): ?>
    <section class="seksi-detail">
        <h2 class="t-judul-2">Fasilitas</h2>
        <ul class="daftar-fasilitas">
            <?php foreach ($fasilitas as $f): ?>
                <li><img src="/assets/img/ikon-parkir.svg" width="20" height="20" alt=""><?= e(ucfirst($f)) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <section class="seksi-detail">
        <h2 class="t-judul-2">Lokasi dan rute</h2>
        <a class="pratinjau-peta" href="<?= e($rute) ?>" target="_blank" rel="noopener">
            <img src="/assets/img/ikon-lokasi-besar.svg" width="32" height="32" alt="">
            <span class="t-keterangan aksen">Buka di peta</span>
        </a>
        <p class="t-body"><?= e($listing->alamat) ?>, <?= e($listing->kecamatan) ?>, Kota Bogor</p>
    </section>

    <?php if ($umkmSekitar): ?>
    <section class="seksi-detail">
        <div class="judul-layar">
            <h2 class="t-judul-2">UMKM warga di sekitar</h2>
            <p class="t-body">Belanja di warga sekitar membantu ekonomi lokal.</p>
        </div>
        <div class="gulir-kartu">
            <?php foreach ($umkmSekitar as $u) { $kartu($u, 'kecil'); } ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($serupa): ?>
    <section class="seksi-detail">
        <h2 class="t-judul-2">Tempat serupa di sekitar</h2>
        <?php foreach ($serupa as $w) { $kartu($w, 'baris'); } ?>
    </section>
    <?php endif; ?>
</main>

<div class="bilah-aksi">
    <div class="harga">
        <span class="t-keterangan">Mulai dari</span>
        <span class="t-judul-2"><?= e($listing->harga()) ?></span>
    </div>
    <a class="tombol" href="<?= e($rute) ?>" target="_blank" rel="noopener">Lihat rute</a>
</div>
