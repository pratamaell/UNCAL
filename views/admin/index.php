<?php
use App\Core\Csrf;
use App\Core\View;
use App\Services\FasilitasListing;
use App\Services\JamOperasional;
$e=View::escape(...);
$title='Dasbor admin';
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content admin-dashboard" data-admin-dashboard>
    <section class="dashboard-heading">
        <div>
            <p class="eyebrow">RUANG ADMIN</p>
            <h1>Dasbor</h1>
            <p class="meta">Pantau katalog UNCAL dan selesaikan antrean yang perlu ditinjau.</p>
        </div>
        <div class="dashboard-actions">
            <a class="button secondary" href="/admin/listing"><img src="/assets/img/ikon-menu-listing.svg" alt="">Pantau katalog</a>
            <a class="button secondary" href="/admin/kategori"><img src="/assets/img/ikon-menu-listing.svg" alt="">Kelola kategori</a>
            <a class="button secondary" href="/admin/laporan-agregat"><img src="/assets/img/ikon-menu-laporan.svg" alt="">Laporan agregat</a>
            <a class="button secondary" href="/admin/riwayat"><img src="/assets/img/ikon-menu-laporan.svg" alt="">Riwayat keputusan</a>
            <a class="button" href="/admin/blocklist"><img src="/assets/img/ikon-menu-blocklist.svg" alt="">Moderasi kata</a>
        </div>
    </section>

    <section class="dashboard-stats" aria-label="Ringkasan UNCAL">
        <article class="stat-tile"><span class="stat-icon"><img src="/assets/img/ikon-alam.svg" alt=""></span><span class="stat-copy"><span>Wisata terbit</span><strong data-live-count="wisata"><?= number_format((int)$stats['wisata'],0,',','.') ?></strong></span><span class="stat-caption">Tempat terverifikasi</span></article>
        <article class="stat-tile"><span class="stat-icon"><img src="/assets/img/ikon-kuliner.svg" alt=""></span><span class="stat-copy"><span>UMKM terbit</span><strong data-live-count="umkm"><?= number_format((int)$stats['umkm'],0,',','.') ?></strong></span><span class="stat-caption">Usaha terverifikasi</span></article>
        <article class="stat-tile"><span class="stat-icon"><img src="/assets/img/ikon-nav-profil.svg" alt=""></span><span class="stat-copy"><span>Pengguna</span><strong data-live-count="pengguna"><?= number_format((int)$stats['pengguna'],0,',','.') ?></strong></span><span class="stat-caption">Wisatawan dan pengelola</span></article>
        <article class="stat-tile stat-tile-accent"><span class="stat-icon"><img src="/assets/img/ikon-menu-kurasi.svg" alt=""></span><span class="stat-copy"><span>Perlu ditinjau</span><strong data-live-count="antrean"><?= number_format((int)$stats['antrean'],0,',','.') ?></strong></span><span class="stat-caption">Semua antrean moderasi</span></article>
    </section>

    <section class="queue-section" aria-labelledby="queue-heading">
        <div class="queue-heading"><div><p class="eyebrow">TINDAKAN</p><h2 id="queue-heading">Antrean moderasi</h2></div><div class="queue-heading-meta"><span class="dashboard-live-status"><i aria-hidden="true"></i><span data-admin-live-status>Memuat pembaruan otomatis…</span></span><span class="queue-total" data-live-count="antrean"><?= (int)$stats['antrean'] ?> item</span></div></div>
        <div class="queue-grid">
            <article class="queue-card queue-card-wide" id="listing-pending">
                <header class="queue-card-heading"><div><h3>Listing menunggu verifikasi</h3><p>Pastikan informasi listing jelas sebelum diterbitkan.</p></div><span class="queue-count" data-live-count="listing_pending"><?= count($items) ?></span></header>
                <?php if(!$items): ?><div class="queue-empty"><img src="/assets/img/ikon-terverifikasi.svg" alt=""><p>Semua listing sudah ditinjau.</p></div><?php else: ?>
                <div class="table-wrap"><table class="table queue-table"><thead><tr><th>Nama listing</th><th>Jenis</th><th>Kategori</th><th><span class="sr-only">Aksi</span></th></tr></thead><tbody><?php foreach($items as $item):$hours=JamOperasional::formatForDisplay($item['jam_operasional_detail']??'{}',$item['jam_operasional']??'');$facilities=FasilitasListing::decode($item['fasilitas']??[]);$known=View::toBool($item['harga_diketahui']??false);$allEco=true;for($criterion=1;$criterion<=5;$criterion++)$allEco=$allEco&&View::toBool($item['ekowisata_k'.$criterion]??false); ?><tr><td><strong><?= $e($item['nama']) ?></strong><details class="admin-listing-review"><summary>Lihat detail listing</summary><div class="admin-listing-review-body"><?php if($item['foto']): ?><img class="admin-listing-review-photo" src="<?= $e($item['foto']) ?>" alt="Foto <?= $e($item['nama']) ?>"><?php endif; ?><dl><div><dt>Deskripsi</dt><dd><?= nl2br($e($item['deskripsi']?:'Belum diisi')) ?></dd></div><div><dt>Alamat</dt><dd><?= $e($item['alamat']?:'Belum diisi') ?><?= $item['kecamatan']?' · '.$e($item['kecamatan']):'' ?></dd></div><div><dt>Kontak</dt><dd><?= $e($item['kontak']?:'Tidak dicantumkan') ?></dd></div><div><dt>Harga</dt><dd><?php if(!$known): ?>Belum dicantumkan<?php elseif((int)$item['harga_min']===(int)$item['harga_max']): ?>Rp <?= number_format((int)$item['harga_min'],0,',','.') ?><?php else: ?>Rp <?= number_format((int)$item['harga_min'],0,',','.') ?>–<?= number_format((int)$item['harga_max'],0,',','.') ?><?php endif; ?></dd></div><div><dt>Jam operasional</dt><dd><?= $hours!==''?nl2br($e($hours)):'Belum dicantumkan' ?></dd></div><div><dt>Fasilitas</dt><dd><?= $facilities?$e(implode(', ',$facilities)):'Belum dicantumkan' ?></dd></div><div><dt>Info ramah muslim</dt><dd><?= View::toBool($item['ramah_muslim']??false)?'Ditandai oleh pengelola':'Tidak ditandai' ?></dd></div><?php if($item['jenis']==='umkm'): ?><div><dt>Info halal</dt><dd><?= ($item['halal_status']??'belum_diketahui')==='klaim_pemilik'?'Pernyataan pengelola (belum bersertifikat)':'Belum ada informasi' ?></dd></div><?php else: ?><div><dt>Aspek ekowisata</dt><dd><?= $allEco?'Lima aspek ditandai':'Belum memenuhi seluruh lima aspek' ?></dd></div><?php endif; ?></dl></div></details></td><td><?= $e($item['jenis']==='wisata'?'Wisata':'UMKM') ?></td><td><?= $e($item['nama_kategori']) ?></td><td><div class="actions"><form method="post" action="/admin/listing/<?= $e($item['jenis']) ?>/<?= (int)$item['id'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="terverifikasi"><button class="queue-approve" type="submit">Terbitkan</button></form><form method="post" action="/admin/listing/<?= $e($item['jenis']) ?>/<?= (int)$item['id'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="ditolak"><button class="queue-reject" type="submit">Tolak</button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            </article>

            <div class="queue-columns"><div class="queue-column">
            <article class="queue-card" id="review-pending">
                <header class="queue-card-heading"><div><h3>Ulasan</h3><p>Ulasan baru menunggu moderasi.</p></div><span class="queue-count" data-live-count="reviews_pending"><?= count($reviews) ?></span></header>
                <?php if(!$reviews): ?><div class="queue-empty"><p>Tidak ada ulasan baru.</p></div><?php else: ?><div class="queue-records"><?php foreach($reviews as $review): ?><section class="queue-record"><div class="queue-record-meta"><strong><?= $e($review['target']) ?></strong><span><?= $e($review['nama']) ?> · <?= (int)$review['rating'] ?>/5</span></div><p><?= $e($review['komentar']) ?></p><div class="actions"><form method="post" action="/admin/ulasan/<?= (int)$review['id_ulasan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="terverifikasi"><button class="queue-approve" type="submit">Terbitkan</button></form><form method="post" action="/admin/ulasan/<?= (int)$review['id_ulasan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="ditolak"><button class="queue-reject" type="submit">Tolak</button></form></div></section><?php endforeach; ?></div><?php endif; ?>
            </article>
            <article class="queue-card" id="revision-pending">
                <header class="queue-card-heading"><div><h3>Revisi identitas</h3><p>Perubahan identitas perlu disetujui admin.</p></div><span class="queue-count" data-live-count="revisions_pending"><?= count($revisions) ?></span></header>
                <?php if(!$revisions): ?><div class="queue-empty"><p>Tidak ada revisi baru.</p></div><?php else: ?><div class="queue-records"><?php foreach($revisions as $revision):$change=is_array($revision['perubahan'])?$revision['perubahan']:(json_decode((string)$revision['perubahan'],true)?:[]); ?><section class="queue-record"><div class="queue-record-meta"><strong><?= $e($revision['target']) ?></strong><span><?= $e($revision['pengaju']) ?> · <?= $e(ucfirst($revision['jenis'])) ?></span></div><dl class="revision-preview"><?php foreach($change as $field=>$value): ?><div><dt><?= $e(['nama'=>'Nama','alamat'=>'Alamat','kecamatan'=>'Kecamatan','latitude'=>'Latitude','longitude'=>'Longitude','id_kategori'=>'ID kategori'][$field]??$field) ?></dt><dd><?= $e($value===null||$value===''?'—':(string)$value) ?></dd></div><?php endforeach; ?></dl><div class="actions"><form method="post" action="/admin/revisi/<?= (int)$revision['id_revisi'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="approved"><button class="queue-approve" type="submit">Setujui perubahan</button></form><form method="post" action="/admin/revisi/<?= (int)$revision['id_revisi'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="rejected"><button class="queue-reject" type="submit">Tolak</button></form></div></section><?php endforeach; ?></div><?php endif; ?>
            </article>

            </div><div class="queue-column">
            <article class="queue-card" id="listing-access-pending">
                <header class="queue-card-heading"><div><h3>Permintaan akses listing</h3><p>Admin menghubungkan listing ke akun pengelola setelah verifikasi.</p></div><span class="queue-count" data-live-count="access_pending"><?= count($accessRequests) ?></span></header>
                <div class="manager-access-warning"><strong>Ini bukan perpindahan hak milik.</strong> Persetujuan menautkan listing ke akun agar dapat dikelola. Verifikasi identitas pemohon lewat kanal independen sebelum menyetujui.</div>
                <?php if(!$accessRequests): ?><div class="queue-empty"><p>Tidak ada permintaan akses baru.</p></div><?php else: ?><div class="queue-records"><?php foreach($accessRequests as $access):$proofType=strtolower(pathinfo((string)$access['bukti'],PATHINFO_EXTENSION)); ?><section class="queue-record"><div class="queue-record-meta"><strong><?= $e($access['target']) ?></strong><span><?= $e($access['nama_akun']) ?> · <?= $e($access['jenis']==='wisata'?'Wisata':'UMKM') ?></span></div><p>Nama pemohon: <?= $e($access['nama_pengelola']??'') ?> · Telepon: <?= $e($access['telepon_aktif']??'') ?></p><?php if($access['catatan']): ?><p><?= $e($access['catatan']) ?></p><?php endif; ?><?php if($access['bukti']): ?><a class="admin-proof-link" href="/admin/akses-listing/<?= (int)$access['id_klaim'] ?>/bukti" target="_blank" rel="noopener">Lihat bukti pendukung <small><?= $e(strtoupper($proofType?:'FILE')) ?></small></a><?php endif; ?><div class="actions"><form method="post" action="/admin/akses-listing/<?= (int)$access['id_klaim'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="approved"><button class="queue-approve" type="submit">Berikan akses</button></form><form method="post" action="/admin/akses-listing/<?= (int)$access['id_klaim'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="rejected"><button class="queue-reject" type="submit">Tolak</button></form></div></section><?php endforeach; ?></div><?php endif; ?>
            </article>
            </div></div>

            <article class="queue-card queue-card-wide" id="reports-pending">
                <header class="queue-card-heading"><div><h3>Laporan ulasan</h3><p>Tinjau laporan yang masuk dari wisatawan.</p></div><span class="queue-count"><?= count($reports) ?></span></header>
                <?php if(!$reports): ?><div class="queue-empty"><p>Tidak ada laporan baru.</p></div><?php else: ?><div class="table-wrap"><table class="table queue-table"><thead><tr><th>Tempat</th><th>Isi laporan</th><th>Alasan</th><th>Aksi</th></tr></thead><tbody><?php foreach($reports as $report): ?><tr><td><strong><?= $e($report['target']) ?></strong></td><td><?= $e($report['pelapor']) ?> · <?= (int)$report['rating'] ?>/5<br><?= $e($report['komentar']) ?></td><td><?= $e($report['alasan']) ?></td><td><div class="actions"><form method="post" action="/admin/laporan/<?= (int)$report['id_laporan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="hide"><button class="queue-reject" type="submit">Sembunyikan</button></form><form method="post" action="/admin/laporan/<?= (int)$report['id_laporan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="dismiss"><button class="queue-approve" type="submit">Tolak laporan</button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            </article>
            <article class="queue-card queue-card-wide" id="listing-reports-pending">
                <header class="queue-card-heading"><div><h3>Laporan informasi listing</h3><p>Periksa laporan alamat, jam, harga, kontak, dan foto. Informasi listing tidak diubah otomatis.</p></div><span class="queue-count"><?= count($listingReports) ?></span></header>
                <?php if(!$listingReports): ?><div class="queue-empty"><p>Tidak ada laporan informasi baru.</p></div><?php else: ?><div class="queue-records"><?php foreach($listingReports as $report):$reportCategories=['alamat'=>'Alamat atau lokasi','jam_operasional'=>'Jam operasional','harga'=>'Harga','kontak'=>'Kontak','foto'=>'Foto','lainnya'=>'Informasi lainnya']; ?><section class="queue-record"><div class="queue-record-meta"><strong><?= $e($report['target']) ?></strong><span><?= $e($report['pelapor']) ?> · <?= $report['jenis']==='wisata'?'Wisata':'UMKM' ?> · <?= $e($reportCategories[$report['kategori']]??'Informasi listing') ?></span></div><p><?= $e($report['keterangan']) ?></p><div class="actions"><form method="post" action="/admin/laporan-listing/<?= (int)$report['id_laporan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="diteruskan"><button class="queue-approve" type="submit"><?= !empty($report['owner_user_id'])?'Teruskan ke pengelola':'Tandai ditinjau' ?></button></form><form method="post" action="/admin/laporan-listing/<?= (int)$report['id_laporan'] ?>"><?= Csrf::field() ?><input type="hidden" name="status" value="ditolak"><button class="queue-reject" type="submit">Tolak laporan</button></form></div></section><?php endforeach; ?></div><?php endif; ?>
            </article>
        </div>
    </section>
    <dialog class="admin-reason-dialog" data-admin-reason-dialog aria-labelledby="admin-reason-title">
        <form method="post" action="/admin" data-admin-reason-form>
            <?= Csrf::field() ?><input type="hidden" name="status" data-admin-reason-status>
            <span class="eyebrow">CATATAN MODERASI</span><h2 id="admin-reason-title" data-admin-reason-title>Alasan keputusan</h2>
            <p data-admin-reason-description>Alasan ini akan dikirim kepada pengaju dan disimpan di riwayat keputusan.</p>
            <label class="field" for="admin-decision-reason"><span>Alasan (minimal 5 karakter)</span><textarea id="admin-decision-reason" name="alasan" minlength="5" maxlength="500" required placeholder="Jelaskan alasan keputusan dengan singkat dan jelas."></textarea></label>
            <div class="actions"><button class="button secondary" type="button" data-admin-reason-cancel>Batal</button><button type="submit">Simpan keputusan</button></div>
        </form>
    </dialog>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
