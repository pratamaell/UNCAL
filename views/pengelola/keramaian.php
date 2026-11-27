<?php
use App\Core\Csrf;
use App\Core\View;
$e=View::escape(...);$title='Info keramaian';
$statusLabels=['sepi'=>'Sepi','normal'=>'Normal','padat'=>'Padat'];
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content manager-page manager-crowd-page">
    <section class="section-head"><div><p class="eyebrow">INFO UNTUK PENGUNJUNG</p><h1>Keramaian tempat wisata</h1><p>Perbarui kondisi di lokasi agar wisatawan bisa merencanakan kunjungan dengan lebih nyaman.</p></div><a class="button secondary" href="/pengelola" data-smart-back>← Kembali</a></section>
    <?php if(!$items): ?><div class="empty">Belum ada listing wisata milik Anda yang bisa diperbarui. Info keramaian hanya tersedia untuk tempat wisata.</div><?php else: ?>
        <div class="manager-crowd-list"><?php foreach($items as $item):$status=$item['crowd_fresh']?($item['crowd_status']??'normal'):''; ?>
            <article class="panel manager-crowd-card">
                <div class="manager-crowd-head"><div><span class="eyebrow">WISATA</span><h2><?= $e($item['nama']) ?></h2><span class="manager-crowd-badge <?= $item['crowd_fresh']?'is-fresh':'is-stale' ?>"><span aria-hidden="true"></span><?= $item['crowd_fresh']?$e($statusLabels[$status]??'Normal'):'Belum diperbarui' ?></span></div><a class="manager-crowd-view" href="/tempat/wisata/<?= (int)$item['id'] ?>">Lihat halaman wisatawan <span aria-hidden="true">↗</span></a></div>
                <div class="manager-crowd-card-bottom"><p><?php if($item['crowd_updated_at']&&$item['crowd_fresh']): ?>Terakhir diperbarui <?= $e(date('d M Y, H:i',strtotime($item['crowd_updated_at']))) ?> WIB<?php else: ?>Belum ada laporan kondisi terbaru dari lokasi ini.<?php endif; ?><small>Status tampil di detail wisata dan berlaku selama 24 jam.</small></p><button class="button" type="button" data-crowd-open data-crowd-id="<?= (int)$item['id'] ?>" data-crowd-name="<?= $e($item['nama']) ?>" data-crowd-status="<?= $e($status) ?>">Perbarui keramaian</button></div>
            </article>
        <?php endforeach; ?></div>
        <p class="manager-note">Pilih kondisi sesuai keadaan di lokasi. Setelah 24 jam, status otomatis ditandai belum diperbarui. Saat status Padat, wisatawan dapat melihat saran tempat lain.</p>
        <dialog class="manager-crowd-dialog" data-crowd-dialog aria-labelledby="crowdDialogTitle"><div class="manager-crowd-dialog-handle" aria-hidden="true"></div><header><div><h2 id="crowdDialogTitle">Perbarui keramaian</h2><p data-crowd-dialog-listing>Pilih kondisi terkini di tempat wisata.</p></div><button type="button" data-crowd-close aria-label="Tutup">×</button></header><form method="post" data-crowd-form action="/pengelola/keramaian/wisata/<?= (int)$items[0]['id'] ?>"><?= Csrf::field() ?><fieldset><legend>Kondisi saat ini</legend><label class="manager-crowd-choice"><input type="radio" name="status" value="sepi" required><span class="manager-crowd-radio"></span><span><strong>Sepi</strong><small>Pengunjung sedikit, tidak perlu antre.</small></span></label><label class="manager-crowd-choice"><input type="radio" name="status" value="normal" required><span class="manager-crowd-radio"></span><span><strong>Normal</strong><small>Ramai wajar, antrean singkat.</small></span></label><label class="manager-crowd-choice"><input type="radio" name="status" value="padat" required><span class="manager-crowd-radio"></span><span><strong>Padat</strong><small>Penuh. Wisatawan akan disarankan ke tempat lain.</small></span></label></fieldset><p class="manager-crowd-dialog-note">Info ini langsung terlihat oleh wisatawan dan berlaku selama 24 jam.</p><button class="manager-crowd-save" type="submit">Simpan status</button></form></dialog>
    <?php endif; ?>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
