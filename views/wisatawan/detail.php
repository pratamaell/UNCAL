<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Services\FasilitasListing;
use App\Services\JamOperasional;
$e=View::escape(...);
$title=$item['nama'];
$typeLabel=$type==='wisata'?'Wisata':'UMKM & kuliner';
$itemId=(int)$item['id_'.$type];
$contact=trim((string)($type==='wisata'?($item['telepon']??''):($item['kontak']??'')));
$phone=preg_match('/^[+()0-9 .-]{7,30}$/',$contact)?preg_replace('/\D+/','',$contact):'';
$whatsapp=$phone!==''?(str_starts_with($phone,'0')?'62'.substr($phone,1):$phone):'';
$address=trim((string)($item['alamat']??''));
$district=trim((string)($item['kecamatan']??''));
$hasCoordinates=!empty($item['latitude'])&&!empty($item['longitude']);
$hoursDisplay=JamOperasional::formatForDisplay($item['jam_operasional_detail']??null,$item['jam_operasional']??null);
$facilities=FasilitasListing::decode($item['fasilitas']??[]);
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content listing-detail-page">
    <a class="tourist-back-link" href="/jelajah" data-smart-back>← Kembali</a>
    <div class="detail listing-detail-grid">
        <article class="detail-main listing-detail-card">
            <div class="detail-photo listing-detail-photo">
                <?php if(!empty($item['foto'])): ?><img src="<?= $e($item['foto']) ?>" alt="Foto <?= $e($item['nama']) ?>"><?php else: ?><img src="/assets/img/placeholder.svg" alt="Foto belum tersedia"><?php endif; ?>
                <span class="listing-photo-category"><?= $e($item['nama_kategori']) ?></span>
            </div>
            <div class="detail-content listing-detail-content">
                <div class="listing-detail-kicker"><?= $typeLabel ?> <span aria-hidden="true">·</span> Bogor</div>
                <h1><?= $e($item['nama']) ?></h1>
                <div class="badges listing-detail-badges">
                    <span class="badge">Terverifikasi</span>
                    <?php if(!empty($item['ekowisata'])): ?><span class="badge eco-badge">Ekowisata</span><?php endif; ?>
                    <?php if($type==='umkm'&&($item['halal_status']??'belum_diketahui')!=='belum_diketahui'): ?><span class="badge">Info halal dari pengelola</span><?php endif; ?>
                </div>
                <div class="listing-detail-rating"><span class="listing-rating-star" aria-hidden="true">★</span><strong><?= $item['rating']!==null?$e(number_format((float)$item['rating'],1,',','.')):'—' ?></strong><span><?= (int)$item['review_count'] ?> ulasan</span></div>

                <section class="listing-info-section">
                    <h2>Tentang tempat ini</h2>
                    <p><?= !empty($item['deskripsi'])?nl2br($e($item['deskripsi'])):'Informasi deskripsi belum ditambahkan.' ?></p>
                    <?php if(!empty($item['ramah_muslim'])): ?><span class="listing-owner-info-badge"><img src="/assets/img/ikon-ibadah.svg" alt="">Info ramah muslim dari pengelola</span><?php endif; ?>
                </section>

                <div class="listing-facts">
                    <div class="listing-fact"><span class="listing-fact-icon" aria-hidden="true">⌖</span><div><strong>Lokasi</strong><span><?= $address!==''?$e($address):'Alamat belum dicantumkan' ?><?= $district!==''?' · '.$e($district):'' ?><?= $district!==''?', Kota Bogor':'' ?></span></div></div>
                    <?php if($hoursDisplay!==''): ?><div class="listing-fact"><span class="listing-fact-icon" aria-hidden="true">◷</span><div><strong>Jam operasional</strong><span><?= nl2br($e($hoursDisplay)) ?></span></div></div><?php endif; ?>
                    <?php if($facilities): ?><div class="listing-fact"><span class="listing-fact-icon" aria-hidden="true">⌖</span><div><strong>Fasilitas</strong><span><?= $e(implode(' · ',$facilities)) ?></span></div></div><?php endif; ?>
                    <?php if($contact!==''): ?><div class="listing-fact"><span class="listing-fact-icon" aria-hidden="true">☎</span><div><strong>Kontak</strong><span><?php if($phone!==''): ?><a href="tel:<?= $e($phone) ?>"><?= $e($contact) ?></a><?php else: ?><?= $e($contact) ?><?php endif; ?></span></div></div><?php endif; ?>
                </div>

                <details class="listing-info-report">
                    <summary>Ada informasi yang keliru atau sudah berubah?</summary>
                    <div class="listing-info-report-content">
                        <p>Beri tahu admin bagian yang perlu diperiksa. Laporan tidak langsung mengubah informasi listing.</p>
                        <?php if(Auth::role()==='wisatawan'): ?>
                        <form class="form-stack" method="post" action="/laporkan-listing/<?= $e($type) ?>/<?= $itemId ?>">
                            <?= Csrf::field() ?>
                            <label class="field" for="listing-report-category"><span>Bagian informasi</span><select id="listing-report-category" name="kategori" required><option value="">Pilih bagian</option><option value="alamat">Alamat atau lokasi</option><option value="jam_operasional">Jam operasional</option><option value="harga">Harga</option><option value="kontak">Kontak</option><option value="foto">Foto</option><option value="lainnya">Lainnya</option></select></label>
                            <label class="field" for="listing-report-comment"><span>Keterangan</span><textarea id="listing-report-comment" name="keterangan" minlength="10" maxlength="1000" required placeholder="Jelaskan informasi yang perlu diperiksa…"></textarea></label>
                            <button type="submit">Kirim laporan</button>
                        </form>
                        <?php elseif(!Auth::check()): ?><p class="listing-report-login"><a href="/masuk">Masuk sebagai wisatawan</a> untuk melaporkan informasi listing.</p><?php else: ?><p class="help">Fitur laporan informasi tersedia untuk akun wisatawan.</p><?php endif; ?>
                    </div>
                </details>

                <?php if($type==='umkm'&&!empty($products)): ?>
                <section class="public-products listing-products">
                    <div class="listing-subsection-heading"><div><span class="eyebrow">YANG TERSEDIA</span><h2>Produk dan harga</h2></div><span class="listing-product-count"><?= count($products) ?> produk</span></div>
                    <div class="listing-product-grid">
                        <?php foreach($products as $product): ?><article class="listing-product-card">
                            <?php if(!empty($product['foto_path'])): ?><img src="<?= $e($product['foto_path']) ?>" alt="Produk <?= $e($product['nama']) ?>" loading="lazy"><?php else: ?><div class="listing-product-placeholder" aria-hidden="true">UNCAL</div><?php endif; ?>
                            <div><h3><?= $e($product['nama']) ?></h3><?php if(!empty($product['deskripsi'])): ?><p><?= $e($product['deskripsi']) ?></p><?php endif; ?><strong><?= App\Core\View::toBool($product['tersedia'])?('Rp '.number_format((int)$product['harga'],0,',','.')):'Saat ini habis' ?></strong></div>
                        </article><?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>
            </div>
        </article>

        <aside class="detail-aside listing-detail-aside">
            <section class="panel listing-visit-panel">
                <span class="eyebrow">RENCANAKAN KUNJUNGAN</span>
                <div class="listing-price-block"><span><?= $type==='wisata'?'Harga tiket':'Kisaran harga' ?></span><strong><?php if($type==='wisata'): ?>Rp <?= number_format((float)$item['harga_tiket'],0,',','.') ?><?php elseif(!App\Core\View::toBool($item['harga_diketahui'])): ?>Belum dicantumkan<?php elseif((int)$item['harga_max']===0): ?>Gratis<?php else: ?>Rp <?= number_format((int)$item['harga_min'],0,',','.') ?><?= (int)$item['harga_max']>(int)$item['harga_min']?' – '.number_format((int)$item['harga_max'],0,',','.'):'' ?><?php endif; ?></strong></div>
                <div class="listing-primary-actions">
                    <a class="button" href="/rute/<?= $e($type) ?>/<?= $itemId ?>">Buka rute</a>
                    <?php if($hasCoordinates): ?><a class="button secondary" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?= rawurlencode((string)$item['latitude'].','.(string)$item['longitude']) ?>" target="_blank" rel="noopener">Lihat di peta</a><?php endif; ?>
                    <?php if($whatsapp!==''): ?><a class="button secondary" href="https://wa.me/<?= $e($whatsapp) ?>" target="_blank" rel="noopener">Hubungi via WhatsApp</a><?php endif; ?>
                </div>
                <div class="listing-secondary-actions">
                    <a class="listing-action-button listing-share-button" href="/bagikan/<?= $e($type) ?>/<?= $itemId ?>"><img src="/assets/img/ikon-bagikan.svg" alt=""><span>Bagikan tempat</span></a>
                    <?php if(Auth::role()==='wisatawan'): ?><form action="/favorit/<?= $e($type) ?>/<?= $itemId ?>" method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="save"><button class="listing-action-button listing-save-button" type="submit"><img src="/assets/img/ikon-favorit.svg" alt=""><span>Simpan favorit</span></button></form>
                    <?php elseif(Auth::role()==='pengelola'&&empty($item['owner_user_id'])): ?><a class="listing-action-button" href="/pengelola/akses-listing?jenis=<?= $e($type) ?>&amp;id=<?= $itemId ?>"><span>Ajukan akses pengelolaan</span></a>
                    <?php elseif(!Auth::check()): ?><a class="listing-action-button" href="/masuk"><img src="/assets/img/lucide-heart.svg" alt=""><span>Masuk untuk favorit</span></a><?php endif; ?>
                </div>
            </section>
            <section class="panel listing-visitor-panel">
                <div class="listing-subsection-heading"><div><span class="eyebrow">INFO PENGUNJUNG</span><h2><?= $type==='wisata'?'Kondisi tempat':'Aktivitas listing' ?></h2></div></div>
                <?php if($type==='wisata'): ?><div class="crowd <?= empty($crowd['fresh'])?'crowd-no-report':'' ?>"><span class="meta">Keramaian saat ini</span><strong><?= $e($crowd['label']) ?></strong><?php if(($crowd['fresh']??false)): ?><span class="help">Diperbarui <?= $e(date('d M, H:i',strtotime($item['crowd_updated_at']))) ?> WIB</span><?php else: ?><span class="help">Info keramaian perlu diperbarui oleh pengelola tempat.</span><?php endif; ?></div>
                <?php if(Auth::role()==='pengelola'&&(int)($item['owner_user_id']??0)===(int)Auth::id()): ?><form class="field listing-crowd-form" method="post" action="/pengelola/keramaian/wisata/<?= $itemId ?>"><?= Csrf::field() ?><label for="crowd-status">Perbarui kondisi pengunjung</label><select id="crowd-status" name="status" required><option value="sepi" <?= ($item['crowd_status']??'')==='sepi'?'selected':'' ?>>Sepi</option><option value="normal" <?= ($item['crowd_status']??'normal')==='normal'?'selected':'' ?>>Normal</option><option value="padat" <?= ($item['crowd_status']??'')==='padat'?'selected':'' ?>>Padat</option></select><button type="submit">Simpan kondisi</button></form><?php endif; ?>
                <?php else: ?><div class="crowd crowd-no-report"><span class="meta">Keramaian saat ini</span><strong>Tidak tersedia untuk UMKM</strong><span class="help">UNCAL menampilkan info keramaian untuk tempat wisata.</span></div><?php endif; ?>
                <div class="listing-visitor-stats"><div><span>Dilihat</span><strong><?= number_format((int)$item['dilihat_count'],0,',','.') ?></strong></div><div><span>Rute dibuka</span><strong><?= number_format((int)$item['rute_dibuka_count'],0,',','.') ?></strong></div></div>
            </section>
            <?php if($alternatives): ?><section class="panel listing-alternatives"><span class="eyebrow">DI SEKITAR SINI</span><h2>Tempat alternatif</h2><?php foreach($alternatives as $alt): ?><a href="/tempat/<?= $e($type) ?>/<?= (int)$alt['id'] ?>"><?= $e($alt['nama']) ?><span aria-hidden="true">→</span></a><?php endforeach; ?></section><?php endif; ?>
        </aside>
    </div>

    <section class="panel listing-reviews">
        <div class="section-head"><div><span class="eyebrow">PENGALAMAN PENGUNJUNG</span><h2>Ulasan</h2><p>Berbagi pengalaman membantu orang lain menemukan pilihan lokal.</p></div></div>
        <?php if(Auth::role()==='wisatawan'): ?>
        <form class="form-stack" action="/ulasan/<?= $e($type) ?>/<?= $itemId ?>" method="post">
            <?= Csrf::field() ?>
            <fieldset class="field rating-field"><legend>Rating</legend><div class="rating-control" data-rating-control><div class="rating-stars" role="radiogroup" aria-label="Pilih rating dari satu sampai lima bintang"><?php foreach([1=>'Buruk',2=>'Kurang',3=>'Cukup',4=>'Baik',5=>'Sangat baik'] as $score=>$label): ?><label class="rating-star" for="rating-<?= $score ?>" title="<?= $score ?> bintang — <?= $e($label) ?>"><input id="rating-<?= $score ?>" type="radio" name="rating" value="<?= $score ?>" required><span aria-hidden="true">★</span><span class="rating-sr-only"><?= $score ?> bintang — <?= $e($label) ?></span></label><?php endforeach; ?></div><span class="rating-caption" data-rating-caption aria-live="polite">Pilih bintang sesuai pengalaman Anda</span></div></fieldset>
            <div class="field"><label for="komentar">Ulasan</label><textarea id="komentar" name="komentar" maxlength="2000" required placeholder="Ceritakan pengalaman Anda berkunjung ke sini…"></textarea></div>
            <button type="submit">Kirim ulasan</button>
        </form>
        <?php elseif(!Auth::check()): ?><p class="listing-review-login">Masuk untuk berbagi pengalaman. <a href="/masuk">Masuk ke akun</a></p><?php endif; ?>
        <?php if(!$reviews): ?><div class="empty">Belum ada ulasan untuk tempat ini.</div><?php else: foreach($reviews as $review): ?><article class="review"><div class="listing-review-heading"><div class="listing-review-avatar" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr((string)$review['nama'],0,1))) ?></div><div><strong><?= $e($review['nama']) ?></strong><span class="help"><?= $e(date('d M Y',strtotime($review['created_at']))) ?></span></div><div class="stars" aria-label="Rating <?= (int)$review['rating'] ?> dari 5"><?= str_repeat('★',(int)$review['rating']) ?><?= str_repeat('☆',5-(int)$review['rating']) ?></div></div><p><?= nl2br($e($review['komentar'])) ?></p><?php if(Auth::role()==='wisatawan'&&(int)$review['id_user']!==(int)Auth::id()): ?><details><summary>Laporkan ulasan</summary><form class="form-stack" method="post" action="/laporkan-ulasan/<?= (int)$review['id_ulasan'] ?>"><?= Csrf::field() ?><label class="field"><span class="help">Alasan laporan</span><input name="alasan" maxlength="500" required></label><button class="secondary" type="submit">Kirim laporan</button></form></details><?php endif; ?></article><?php endforeach; endif; ?>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
