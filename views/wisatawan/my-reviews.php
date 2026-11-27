<?php
use App\Core\Csrf;
use App\Core\View;
$e=View::escape(...);
$title='Ulasan saya';
$statusLabels=['menunggu_review'=>'Menunggu moderasi','terverifikasi'=>'Sudah diterbitkan','ditolak'=>'Tidak diterbitkan','disembunyikan'=>'Disembunyikan oleh admin'];
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content my-reviews-page">
    <a class="tourist-back-link" href="/profil" data-smart-back>← Kembali</a>
    <section class="section-head">
        <div><p class="eyebrow">KONTRIBUSI SAYA</p><h1>Ulasan saya</h1><p class="meta">Lihat status, perbarui, atau hapus ulasan yang pernah kamu kirim.</p></div>
        <a class="button secondary" href="/jelajah">Jelajahi tempat</a>
    </section>
    <?php if(!$reviews): ?>
        <section class="empty my-reviews-empty"><img src="/assets/img/ikon-bintang.svg" alt="" width="36" height="36"><h2>Belum ada ulasan</h2><p>Setelah berkunjung, ceritakan pengalamanmu untuk membantu wisatawan lain.</p><a class="button" href="/jelajah">Cari tempat untuk diulas</a></section>
    <?php else: ?>
        <section class="my-review-list" aria-label="Daftar ulasan saya">
            <?php foreach($reviews as $review):$status=(string)($review['status']??'terverifikasi');$type=(string)$review['jenis'];$targetId=(int)$review['target_id'];$id=(int)$review['id_ulasan']; ?>
                <article class="panel my-review-card">
                    <div class="my-review-heading">
                        <div><span class="eyebrow"><?= $type==='wisata'?'WISATA':'UMKM LOKAL' ?></span><h2><a href="/tempat/<?= $e($type) ?>/<?= $targetId ?>"><?= $e($review['target_nama']) ?></a></h2></div>
                        <span class="badge <?= $status==='terverifikasi'?'':'pending' ?>"><?= $e($statusLabels[$status]??'Dalam peninjauan') ?></span>
                    </div>
                    <div class="my-review-rating" aria-label="Rating <?= (int)$review['rating'] ?> dari 5"><span aria-hidden="true"><?= str_repeat('★',(int)$review['rating']) ?><?= str_repeat('☆',5-(int)$review['rating']) ?></span><strong><?= (int)$review['rating'] ?>/5</strong><small>Dikirim <?= $e(date('d M Y',strtotime($review['created_at']))) ?></small></div>
                    <p class="my-review-comment"><?= nl2br($e($review['komentar']??'')) ?></p>
                    <?php if($status==='menunggu_review'): ?><p class="help">Ulasanmu sedang diperiksa admin sebelum ditampilkan.</p><?php elseif($status==='ditolak'): ?><p class="help">Ulasan ini belum diterbitkan. Perbarui isinya agar dapat ditinjau kembali.</p><?php elseif($status==='disembunyikan'): ?><p class="help">Ulasan ini tidak tampil untuk umum. Kamu bisa memperbaruinya untuk dikirim kembali ke moderasi.</p><?php endif; ?>
                    <details class="my-review-edit">
                        <summary>Edit ulasan</summary>
                        <form class="form-stack" method="post" action="/ulasan-saya/<?= $id ?>/edit">
                            <?= Csrf::field() ?>
                            <fieldset class="field rating-field"><legend>Rating</legend><div class="rating-control"><div class="rating-stars" role="radiogroup" aria-label="Pilih rating dari satu sampai lima bintang"><?php foreach([1,2,3,4,5] as $score): ?><label class="rating-star" for="my-rating-<?= $id ?>-<?= $score ?>" title="<?= $score ?> bintang"><input id="my-rating-<?= $id ?>-<?= $score ?>" type="radio" name="rating" value="<?= $score ?>" <?= (int)$review['rating']===$score?'checked':'' ?> required><span aria-hidden="true">★</span><span class="rating-sr-only"><?= $score ?> bintang</span></label><?php endforeach; ?></div></div></fieldset>
                            <div class="field"><label for="my-comment-<?= $id ?>">Ulasan</label><textarea id="my-comment-<?= $id ?>" name="komentar" maxlength="2000" required><?= $e($review['komentar']??'') ?></textarea></div>
                            <p class="help">Setelah diperbarui, ulasan akan masuk moderasi lagi.</p>
                            <button type="submit">Simpan dan kirim ulang</button>
                        </form>
                    </details>
                    <form class="my-review-delete" method="post" action="/ulasan-saya/<?= $id ?>/hapus" data-confirm-title="Hapus ulasan ini?" data-confirm="Ulasan ini akan dihapus permanen dan tidak bisa dikembalikan." data-confirm-accept="Ya, hapus ulasan">
                        <?= Csrf::field() ?><button class="button ghost" type="submit">Hapus ulasan</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
