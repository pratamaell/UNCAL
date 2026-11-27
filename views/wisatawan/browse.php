<?php
use App\Core\View;
$e=View::escape(...);
$title='Jelajah lokal';
$categoryLabels=['Wisata Alam'=>'Alam','Kerajinan'=>'Buatan','Wisata Budaya'=>'Religi/Budaya','Kuliner'=>'Kuliner Khas'];
$iconFor=static function(string $category):string{$category=mb_strtolower($category);if(str_contains($category,'kuliner'))return'kuliner';if(str_contains($category,'budaya')||str_contains($category,'religi'))return'religi';if(str_contains($category,'buatan')||str_contains($category,'kerajinan'))return'buatan';return'alam';};
$budgetLabels=['gratis'=>'Gratis','murah'=>'Murah · Rp1–25 ribu','sedang'=>'Sedang · Rp25–75 ribu','mahal'=>'Mahal · di atas Rp75 ribu'];
$selectedBudgets=(array)($filters['budget']??[]);$selectedCategories=(array)($filters['kategori']??[]);
$activeFilterLabels=[];
if($filters['jenis']!=='')$activeFilterLabels[]=$filters['jenis']==='umkm'?'UMKM':'Wisata';
foreach($selectedCategories as $category)$activeFilterLabels[]=$categoryLabels[$category]??$category;
foreach($selectedBudgets as $budget)$activeFilterLabels[]=$budgetLabels[$budget]??$budget;
if($filters['kecamatan']!=='')$activeFilterLabels[]=$filters['kecamatan'];
if($filters['min']!=='')$activeFilterLabels[]='Min. Rp '.number_format((float)$filters['min'],0,',','.');
if($filters['max']!=='')$activeFilterLabels[]='Maks. Rp '.number_format((float)$filters['max'],0,',','.');
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content browse-page">
    <section class="browse-heading">
        <div><span class="browse-eyebrow">CERITA LOKAL, PENGALAMAN BARU</span><h1>Jelajahi Bogor</h1><p>Temukan wisata, kuliner, dan usaha lokal yang cocok untukmu.</p></div>
        <span class="browse-result-count"><strong><?= count($items) ?></strong> tempat</span>
    </section>
    <form class="browse-search" method="get" action="/jelajah" role="search">
        <img class="browse-search-icon" src="/assets/img/ikon-cari.svg" width="21" height="21" alt="">
        <input type="search" name="q" value="<?= $e($filters['q']) ?>" placeholder="Cari tempat, kuliner, atau area" aria-label="Cari tempat, kuliner, atau area">
        <?php foreach($selectedBudgets as $budget): ?><input type="hidden" name="budget[]" value="<?= $e($budget) ?>"><?php endforeach;foreach($selectedCategories as $category): ?><input type="hidden" name="kategori[]" value="<?= $e($category) ?>"><?php endforeach;foreach(['jenis','kecamatan','min','max'] as $filter):if(($filters[$filter]??'')!==''): ?><input type="hidden" name="<?= $e($filter) ?>" value="<?= $e($filters[$filter]) ?>"><?php endif;endforeach; ?>
        <button class="browse-search-submit" type="submit" aria-label="Cari"><img src="/assets/img/ikon-cari.svg" width="18" height="18" alt=""><span>Cari</span></button>
        <button class="browse-filter-button" type="button" data-sheet-open="filterSheet" aria-label="Buka filter"><img src="/assets/img/ikon-filter.svg" width="19" height="19" alt=""><span>Filter</span><?php if(count($activeFilterLabels)): ?><small><?= count($activeFilterLabels) ?></small><?php endif; ?></button>
    </form>
    <?php if($activeFilterLabels): ?><div class="browse-active-filters" aria-label="Filter aktif"><span class="browse-active-label">Filter aktif</span><?php foreach($activeFilterLabels as $label): ?><span class="browse-filter-chip"><?= $e($label) ?></span><?php endforeach; ?><a href="/jelajah<?= $filters['q']!==''?'?'.$e(http_build_query(['q'=>$filters['q']])):'' ?>">Hapus semua</a></div><?php endif; ?>
    <dialog class="bottom-sheet browse-filter-dialog" id="filterSheet" aria-labelledby="filterSheetTitle"><div class="bottom-sheet-handle" aria-hidden="true"></div><div class="bottom-sheet-head"><h2 id="filterSheetTitle">Filter</h2><button class="browse-filter-close" type="button" data-sheet-close aria-label="Tutup filter">×</button></div><div class="bottom-sheet-content">
        <form id="browse-filter-form" class="browse-filter-form" method="get" action="/jelajah">
            <input type="hidden" name="q" value="<?= $e($filters['q']) ?>">
            <section class="browse-filter-section"><h3>Budget per orang</h3><p>Boleh pilih lebih dari satu.</p><div class="browse-filter-options"><?php foreach($budgetLabels as $value=>$label): ?><label class="browse-filter-option"><input type="checkbox" name="budget[]" value="<?= $e($value) ?>" <?= in_array($value,$selectedBudgets,true)?'checked':'' ?>><span><?= $e($label) ?></span></label><?php endforeach; ?></div></section>
            <section class="browse-filter-section"><h3>Atau isi rentang sendiri</h3><p>Pakai bila kelompok budget di atas tidak pas.</p><div class="browse-price-range"><label for="filter-min">Mulai dari (Rp)<input id="filter-min" name="min" type="number" min="0" inputmode="numeric" value="<?= $e($filters['min']) ?>" placeholder="0"></label><label for="filter-max">Hingga (Rp)<input id="filter-max" name="max" type="number" min="0" inputmode="numeric" value="<?= $e($filters['max']) ?>" placeholder="75.000"></label></div></section>
            <section class="browse-filter-section"><h3>Kategori</h3><div class="browse-filter-options browse-category-options"><?php foreach($categories as $category):$categoryName=(string)$category['nama_kategori']; ?><label class="browse-filter-option browse-category-option"><input type="checkbox" name="kategori[]" value="<?= $e($categoryName) ?>" <?= in_array($categoryName,$selectedCategories,true)?'checked':'' ?>><span><img src="/assets/img/ikon-<?= $e($iconFor($categoryName)) ?>.svg" alt=""><?= $e($categoryLabels[$categoryName]??$categoryName) ?></span></label><?php endforeach; ?></div></section>
            <section class="browse-filter-section browse-filter-extra"><label for="filter-jenis">Jenis tempat</label><select id="filter-jenis" name="jenis"><option value="">Semua tempat</option><option value="wisata" <?= $filters['jenis']==='wisata'?'selected':'' ?>>Wisata</option><option value="umkm" <?= $filters['jenis']==='umkm'?'selected':'' ?>>UMKM &amp; kuliner</option></select><label for="filter-kecamatan">Kecamatan</label><input id="filter-kecamatan" name="kecamatan" value="<?= $e($filters['kecamatan']) ?>" placeholder="Contoh: Bogor Tengah"></section>
        </form>
    </div><div class="browse-filter-footer"><a href="/jelajah<?= $filters['q']!==''?'?'.$e(http_build_query(['q'=>$filters['q']])):'' ?>">Atur ulang</a><button type="submit" form="browse-filter-form">Tampilkan hasil</button></div></dialog>
    <?php if(!$items): ?><div class="browse-empty"><span class="browse-empty-icon"><img src="/assets/img/ikon-cari.svg" width="25" height="25" alt=""></span><h2>Belum menemukan tempat yang cocok</h2><p>Coba kata kunci lain atau sesuaikan filter pencarianmu.</p><a href="/jelajah">Lihat semua tempat</a></div>
    <?php else: ?><div class="grid browse-grid"><?php foreach($items as $item):$type=(string)$item['jenis'];$category=(string)$item['nama_kategori'];$name=(string)$item['nama'];$photo=(string)($item['foto']??''); ?>
        <a class="card browse-card" href="/tempat/<?= $e($type) ?>/<?= (int)$item['id'] ?>"><div class="card-photo browse-card-photo"><?php if($photo): ?><img src="<?= $e($photo) ?>" alt="Foto <?= $e($name) ?>" loading="lazy"><?php else: ?><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" loading="lazy"><?php endif; ?><span class="browse-card-kind"><?= $e($categoryLabels[$category]??$category) ?></span><?php if($item['crowd_status']==='padat'): ?><span class="browse-card-crowd">Ramai</span><?php endif; ?></div><div class="card-body browse-card-body"><span class="browse-card-type"><?= $type==='wisata'?'Wisata':'UMKM lokal' ?></span><h2><?= $e($name) ?></h2><span class="browse-card-location"><img src="/assets/img/ikon-lokasi.svg" width="14" height="14" alt=""><?= $e($item['kecamatan']?:'Lokasi belum dicantumkan') ?></span><div class="browse-card-bottom"><span class="badge">Terverifikasi</span><strong class="browse-card-price"><?php if($type==='wisata'): ?>Tiket Rp <?= number_format((float)$item['harga_min'],0,',','.') ?><?php elseif(!View::toBool($item['harga_diketahui'])): ?>Harga belum dicantumkan<?php elseif((int)$item['harga_max']===0): ?>Gratis<?php else: ?>Rp <?= number_format((float)$item['harga_min'],0,',','.') ?>–<?= number_format((float)$item['harga_max'],0,',','.') ?><?php endif; ?></strong></div></div></a>
    <?php endforeach; ?></div><?php endif; ?>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
