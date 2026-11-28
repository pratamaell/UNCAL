<?php use App\Core\View; $e=View::escape(...);$title='Detail listing';require BASE_PATH.'/views/components/header.php';
$name=(string)$listing['nama'];$verified=(string)$listing['status_verifikasi']==='terverifikasi';$archived=$listing['archived_at']!==null;
$contact=$type==='wisata'?($listing['telepon']??'') : ($listing['kontak']??'');
$price=$type==='wisata'?'Rp '.number_format((float)($listing['harga_tiket']??0),0,',','.'):((!empty($listing['harga_diketahui']))?'Rp '.number_format((float)($listing['harga_min']??0),0,',','.').((float)($listing['harga_max']??0)>(float)($listing['harga_min']??0)?' – Rp '.number_format((float)$listing['harga_max'],0,',','.'):''):'Belum dicantumkan');
?>
<main class="wrap content admin-page admin-listing-detail-page">
    <a class="admin-detail-back" href="/admin/listing<?= $archived?'?status=dihapus':'' ?>"><span aria-hidden="true">←</span> Katalog listing</a>
    <section class="section-head"><div><p class="eyebrow">RUANG ADMIN · DETAIL LISTING</p><h1><?= $e($name) ?></h1><p class="meta"><?= $type==='wisata'?'Tempat wisata':'Usaha lokal' ?> · <?= $e($listing['nama_kategori']) ?> · <?= $e($listing['kecamatan']?:'Lokasi belum dicantumkan') ?></p></div><span class="badge <?= $archived?'pending':($verified?'':'pending') ?>"><?= $archived?'Dihapus dari situs':$e(['pending'=>'Menunggu verifikasi','terverifikasi'=>'Terbit','ditolak'=>'Ditolak'][$listing['status_verifikasi']]??$listing['status_verifikasi']) ?></span></section>
    <div class="admin-detail-grid">
        <section class="panel admin-detail-main">
            <h2>Foto listing</h2>
            <?php if($photos): ?><div class="admin-detail-photos"><?php foreach($photos as $photo): ?><img src="<?= $e($photo['path']) ?>" alt="<?= $e($photo['alt_text']?:'Foto '.$name) ?>" loading="lazy"><?php endforeach; ?></div><?php else: ?><div class="admin-detail-no-photo">Belum ada foto yang diunggah.</div><?php endif; ?>
            <h2>Informasi usaha</h2><dl class="admin-detail-facts">
                <div><dt>Jenis</dt><dd><?= $type==='wisata'?'Wisata':'UMKM' ?></dd></div><div><dt>Kategori</dt><dd><?= $e($listing['nama_kategori']) ?></dd></div>
                <div><dt>Alamat</dt><dd><?= $e($listing['alamat']?:'Belum dicantumkan') ?></dd></div><div><dt>Kontak</dt><dd><?= $e($contact?:'Belum dicantumkan') ?></dd></div>
                <div><dt>Harga</dt><dd><?= $e($price) ?></dd></div><div><dt>Jam operasional</dt><dd><?= $e($listing['jam_operasional']?:'Belum dicantumkan') ?></dd></div>
                <div><dt>Koordinat</dt><dd><?= $listing['latitude']!==null&&$listing['longitude']!==null?$e($listing['latitude'].', '.$listing['longitude']):'Belum dicantumkan' ?></dd></div>
                <div><dt>Pengelola</dt><dd><?= $e($listing['pemilik_nama']?:'Belum diklaim') ?><?= $listing['pemilik_email']?' · '.$e($listing['pemilik_email']):'' ?></dd></div>
                <div class="admin-detail-description"><dt>Deskripsi</dt><dd><?= nl2br($e($listing['deskripsi']?:'Belum ada deskripsi.')) ?></dd></div>
            </dl>
        </section>
        <aside class="panel admin-detail-aside">
            <a class="button secondary" href="/admin/listing/<?= $e($type) ?>/<?= (int)$id ?>/edit">Edit informasi listing</a>
            <h2>Ringkasan</h2><div class="admin-detail-stat"><span>Dilihat</span><strong><?= number_format((int)$listing['dilihat_count'],0,',','.') ?></strong></div>
            <div class="admin-detail-stat"><span>Rating rata-rata</span><strong><?= $listing['rating']!==null?$e(number_format((float)$listing['rating'],1,',','.')).' / 5':'Belum ada' ?></strong></div>
            <?php if($reviews): ?><h3>Ulasan terbaru</h3><ul class="admin-detail-reviews"><?php foreach($reviews as $review): ?><li><strong><?= $e($review['nama']) ?> · <?= (int)$review['rating'] ?>/5</strong><p><?= $e($review['komentar']?:'Tanpa komentar') ?></p></li><?php endforeach; ?></ul><?php else: ?><p class="meta">Belum ada ulasan terverifikasi.</p><?php endif; ?>
            <div class="admin-detail-danger-zone"><p><?= $archived?'Listing ini sedang diarsipkan dan tidak terlihat oleh pengunjung.':'Listing akan disembunyikan dari situs. Data, ulasan, dan statistik tetap tersimpan.' ?></p><form method="post" action="/admin/listing/<?= $e($type) ?>/<?= $id ?>/<?= $archived?'pulihkan':'arsip' ?>" data-confirm-title="<?= $archived?'Pulihkan listing ini?':'Hapus listing dari situs?' ?>" data-confirm="<?= $archived?'Listing akan kembali terlihat oleh pengunjung.':'Listing tidak lagi terlihat oleh pengunjung. Data tetap tersimpan di arsip dan bisa dipulihkan.' ?>" data-confirm-accept="<?= $archived?'Ya, pulihkan':'Ya, hapus dari situs' ?>"><?= \App\Core\Csrf::field() ?><button class="button <?= $archived?'secondary':'danger' ?>" type="submit"><?= $archived?'Pulihkan listing':'Hapus dari situs' ?></button></form></div>
        </aside>
    </div>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
