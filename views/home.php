<?php
use App\Core\Session;
use App\Core\View;
$e=View::escape(...);
$title='Beranda';
$name=trim((string)Session::get('nama',''));
$firstName=$name!==''?explode(' ',$name)[0]:'';
$popular=$items[0]??null;
$recommendations=array_slice($items,1,6);
$featuredKey=$popular?($popular['jenis'].':'.$popular['id']):'';
$reservedKeys=array_fill_keys(array_map(static fn(array $item):string=>$item['jenis'].':'.$item['id'],$recommendations),true);
$discoverMore=array_values(array_filter($items,static fn(array $item):bool=>($item['jenis'].':'.$item['id'])!==$featuredKey&&!isset($reservedKeys[$item['jenis'].':'.$item['id']])));
$nature=array_values(array_filter($discoverMore,static fn(array $item):bool=>str_contains(mb_strtolower((string)$item['nama_kategori']),'alam')));
$local=array_values(array_filter($discoverMore,static fn(array $item):bool=>$item['jenis']==='umkm'));
$categoryLabels=['Wisata Alam'=>'Alam','Kerajinan'=>'Buatan','Wisata Budaya'=>'Religi & budaya','Kuliner'=>'Kuliner'];
$iconFor=static function(string $category):string{$category=mb_strtolower($category);if(str_contains($category,'kuliner'))return'kuliner';if(str_contains($category,'budaya')||str_contains($category,'religi'))return'religi';if(str_contains($category,'kerajinan')||str_contains($category,'buatan'))return'buatan';return'alam';};
$priceFor=static function(array $item):string{if($item['jenis']==='wisata')return'Tiket Rp '.number_format((float)$item['harga_min'],0,',','.');if(!View::toBool($item['harga_diketahui']))return'Harga belum dicantumkan';if((int)$item['harga_max']===0)return'Gratis';return'Mulai Rp '.number_format((float)$item['harga_min'],0,',','.');};
$locationFor=static function(array $item):string{$district=trim((string)($item['kecamatan']??''));return$district!==''?$district.', Bogor':'Kota Bogor';};
$renderCards=static function(array $cards)use($e,$iconFor,$categoryLabels,$priceFor,$locationFor):void{foreach($cards as $item){$type=(string)$item['jenis'];$id=(int)$item['id'];$category=(string)$item['nama_kategori'];$photo=(string)($item['foto']??'');?>
    <a class="home-place-card" href="/tempat/<?= $e($type) ?>/<?= $id ?>">
        <div class="home-place-photo"><?php if($photo!==''): ?><img src="<?= $e($photo) ?>" data-image-fallback="/assets/img/placeholder.svg" alt="Foto <?= $e($item['nama']) ?>" loading="lazy"><?php else: ?><span class="home-place-placeholder home-place-placeholder-<?= $e($iconFor($category)) ?>"><span><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" width="34" height="34"></span><small>Foto belum tersedia</small></span><?php endif; ?><span class="home-place-category"><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" width="15" height="15"><?= $e($categoryLabels[$category]??$category) ?></span></div>
        <div class="home-place-info"><div><h3><?= $e($item['nama']) ?></h3><span class="home-place-location"><img src="/assets/img/ikon-lokasi.svg" alt="" width="14" height="14"><?= $e($locationFor($item)) ?></span></div><div class="home-place-bottom"><span class="home-place-price"><?= $e(trim($priceFor($item))) ?></span><span class="home-place-arrow" aria-hidden="true">↗</span></div></div>
    </a>
<?php }};
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content home-page">
    <section class="home-hero">
        <div class="home-hero-copy">
            <span class="home-eyebrow"><span></span> CERITA LOKAL, PENGALAMAN BARU</span>
            <h1><?= $firstName!==''?'Halo, '.$e($firstName).'!':'Jelajahi Bogor dengan cara yang berbeda.' ?></h1>
            <p>Temukan wisata alam, budaya, dan usaha lokal pilihan di sekitar Bogor.</p>
            <form class="home-search" method="get" action="/jelajah" role="search">
                <img src="/assets/img/ikon-cari.svg" width="21" height="21" alt="">
                <input type="search" name="q" placeholder="Cari tempat atau pengalaman…" aria-label="Cari tempat wisata atau UMKM">
                <button type="submit">Cari tempat</button>
            </form>
            <span class="home-search-hint">Mulai dari nama tempat, kategori, atau area.</span>
        </div>
        <div class="home-hero-art"><img class="home-hero-photo" src="/assets/img/hero-puncak-bogor.jpg" alt="Pegunungan Puncak, Bogor pada pagi hari" loading="lazy"><span class="home-photo-location">Puncak, Bogor</span><small class="home-photo-credit">Foto: <a href="https://commons.wikimedia.org/wiki/File:Pegunungan_Puncak,_Bogor.jpg" target="_blank" rel="noopener noreferrer">Jones Averino / Wikimedia Commons</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 4.0</a> · ditampilkan dengan pemotongan</small></div>
    </section>

    <section class="home-categories" aria-labelledby="home-categories-title">
        <div class="home-section-heading"><div><span class="home-eyebrow">PILIH SUASANANYA</span><h2 id="home-categories-title">Jelajahi berdasarkan kategori</h2></div><a href="/jelajah">Semua kategori <span aria-hidden="true">→</span></a></div>
        <div class="home-category-grid">
            <?php $categoriesByName=array_column($categories,'id_kategori','nama_kategori');$referenceCategories=[['Alam','Wisata Alam','alam','Udara segar & pemandangan'],['Buatan','Kerajinan','buatan','Karya dan aktivitas lokal'],['Religi & budaya','Wisata Budaya','religi','Cerita dan warisan Bogor'],['Kuliner','Kuliner','kuliner','Rasa khas daerah']];foreach($referenceCategories as [$label,$value,$icon,$description]):if(!isset($categoriesByName[$value]))continue; ?>
            <a class="home-category" href="/jelajah?<?= $e(http_build_query(['kategori'=>$value])) ?>"><span class="home-category-icon"><img src="/assets/img/ikon-<?= $e($icon) ?>.svg" alt="" width="23" height="23"></span><span class="home-category-copy"><strong><?= $e($label) ?></strong><small><?= $e($description) ?></small></span><span class="home-category-arrow" aria-hidden="true">↗</span></a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if(!$items): ?><section class="home-empty"><img src="/assets/img/placeholder.svg" alt=""><h2>Tempat pilihan sedang disiapkan</h2><p>Belum ada listing terverifikasi. Coba jelajahi lagi nanti.</p></section><?php endif; ?>

    <?php if($popular): ?><section class="home-featured-section">
        <div class="home-section-heading"><div><span class="home-eyebrow">PILIHAN MINGGU INI</span><h2>Tempat yang sedang menarik perhatian</h2></div><a href="/jelajah">Lihat semua <span aria-hidden="true">→</span></a></div>
        <?php $photo=(string)($popular['foto']??'');$category=(string)$popular['nama_kategori'];$type=(string)$popular['jenis']; ?>
        <a class="home-featured" href="/tempat/<?= $e($type) ?>/<?= (int)$popular['id'] ?>">
            <?php if($photo!==''): ?><img class="home-featured-image" src="<?= $e($photo) ?>" alt="Foto <?= $e($popular['nama']) ?>" loading="lazy"><?php else: ?><div class="home-featured-placeholder"><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" width="72" height="72"></div><?php endif; ?>
            <div class="home-featured-overlay"><span class="home-featured-tag"><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" width="15" height="15"><?= $e($categoryLabels[$category]??$category) ?> <span aria-hidden="true">·</span> <?= $type==='wisata'?'Wisata':'UMKM lokal' ?></span><span class="home-featured-copy"><span class="home-featured-location"><img src="/assets/img/ikon-lokasi.svg" alt="" width="15" height="15"><?= $e($locationFor($popular)) ?></span><strong><?= $e($popular['nama']) ?></strong><span><?= $e(trim($priceFor($popular))) ?></span></span><span class="home-featured-open" aria-hidden="true">↗</span></div>
        </a>
    </section><?php endif; ?>

    <?php if($recommendations): ?><section class="home-list-section"><div class="home-section-heading"><div><span class="home-eyebrow">DIPILIH UNTUKMU</span><h2>Rekomendasi untuk kamu</h2><p>Tempat yang layak masuk daftar kunjunganmu.</p></div><a href="/jelajah">Jelajahi semua <span aria-hidden="true">→</span></a></div><div id="home-recommendations" class="home-place-grid home-recommendation-grid" role="region" aria-label="Rekomendasi tempat, geser untuk melihat pilihan lain"><?php $renderCards($recommendations); ?></div><?php if(count($recommendations)>1): ?><div class="home-carousel-controls" data-carousel-controls data-carousel-target="home-recommendations" aria-label="Navigasi rekomendasi"><button type="button" data-carousel-prev aria-label="Rekomendasi sebelumnya">←</button><div class="home-carousel-progress" aria-hidden="true"><span data-carousel-progress></span></div><span class="home-carousel-count" data-carousel-count aria-live="polite">1 / <?= count($recommendations) ?></span><button type="button" data-carousel-next aria-label="Rekomendasi berikutnya">→</button></div><p class="home-carousel-hint">Geser kartu untuk melihat pilihan lain</p><?php endif; ?></section><?php endif; ?>
    <?php if($nature): ?><section class="home-list-section"><div class="home-section-heading"><div><span class="home-eyebrow">KEMBALI KE ALAM</span><h2>Wisata alam</h2><p>Ruang terbuka dan pemandangan untuk melepas penat.</p></div><a href="/jelajah?<?= $e(http_build_query(['kategori'=>'Wisata Alam'])) ?>">Lihat wisata alam <span aria-hidden="true">→</span></a></div><div class="home-place-grid"><?php $renderCards(array_slice($nature,0,3)); ?></div></section><?php endif; ?>
    <?php if($local): ?><section class="home-list-section"><div class="home-section-heading"><div><span class="home-eyebrow">DUKUNG USAHA LOKAL</span><h2>UMKM lokal pilihan</h2><p>Temukan produk dan rasa dari pelaku usaha sekitar.</p></div><a href="/jelajah?jenis=umkm">Lihat UMKM <span aria-hidden="true">→</span></a></div><div class="home-place-grid"><?php $renderCards(array_slice($local,0,3)); ?></div></section><?php endif; ?>

    <section class="home-bottom-cta" aria-label="Jelajahi semua tempat"><span>Ingin melihat pilihan lainnya?</span><a class="home-cta-button" href="/jelajah">Jelajahi semua tempat di Bogor <span aria-hidden="true">→</span></a></section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
