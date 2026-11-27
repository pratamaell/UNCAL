<?php
use App\Core\View;
$e=View::escape(...);
$title='Favorit saya';
$iconFor=static function(string $category):string{$category=mb_strtolower($category);if(str_contains($category,'kuliner'))return'kuliner';if(str_contains($category,'budaya')||str_contains($category,'religi'))return'religi';if(str_contains($category,'kerajinan')||str_contains($category,'buatan'))return'buatan';return'alam';};
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content favorites-page">
    <section class="favorites-heading">
        <div>
            <span class="eyebrow">KOLEKSI PRIBADI</span>
            <h1>Favorit saya</h1>
            <p>Tempat yang Anda simpan untuk dikunjungi nanti.</p>
        </div>
        <?php if($items): ?><span class="favorites-count"><?= count($items) ?> tempat tersimpan</span><?php endif; ?>
    </section>
    <?php if(!$items): ?>
        <section class="empty favorites-empty"><img src="/assets/img/ikon-favorit.svg" alt=""><h2>Belum ada tempat favorit</h2><p>Simpan tempat yang menarik agar mudah ditemukan lagi nanti.</p><a class="button" href="/jelajah">Jelajahi tempat</a></section>
    <?php else: ?>
        <div class="favorites-grid">
            <?php foreach($items as $item):$type=(string)$item['jenis'];$category=(string)($item['nama_kategori']??''); ?>
            <article class="card favorite-card">
                <a class="favorite-card-link" href="/tempat/<?= $e($type) ?>/<?= (int)$item['id'] ?>">
                    <div class="card-photo favorite-photo">
                        <?php if(!empty($item['foto'])): ?><img src="<?= $e($item['foto']) ?>" alt="Foto <?= $e($item['nama']) ?>" loading="lazy"><?php else: ?><img src="/assets/img/ikon-<?= $e($iconFor($category)) ?>.svg" alt="" loading="lazy"><?php endif; ?>
                        <span class="favorite-type"><?= $e($category) ?> <span aria-hidden="true">·</span> <?= $type==='wisata'?'Wisata':'UMKM' ?></span>
                    </div>
                    <div class="favorite-card-body"><h2><?= $e($item['nama']) ?></h2><span class="badge <?= $item['status_verifikasi']==='terverifikasi'?'':'pending' ?>"><?= $e(ucfirst((string)$item['status_verifikasi'])) ?></span></div>
                </a>
                <form class="favorite-remove-form" action="/favorit/<?= $e($type) ?>/<?= (int)$item['id'] ?>" method="post">
                    <?= App\Core\Csrf::field() ?><input type="hidden" name="action" value="remove">
                    <button class="favorite-remove-button" type="submit"><img src="/assets/img/ikon-hapus.svg" alt=""><span>Hapus dari favorit</span></button>
                </form>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
