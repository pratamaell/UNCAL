<?php
use App\Core\View;
$e=View::escape(...);
$title=$title??'Terjadi kendala';
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content error-page">
    <section class="error-card" aria-labelledby="error-title">
        <div class="error-art" aria-hidden="true">
            <span class="error-art-label">UNCAL · BOGOR</span>
            <strong><?= $e($code??'404') ?></strong>
            <span class="error-art-caption">JALAN LOKAL, CERITA BARU</span>
            <i></i><b></b>
        </div>
        <div class="error-copy">
            <p class="eyebrow"><?= $e($eyebrow??'SEBENTAR YA') ?></p>
            <h1 id="error-title"><?= $e($heading??'Terjadi kendala') ?></h1>
            <p class="error-message"><?= $e($message??'UNCAL belum dapat memproses permintaan ini.') ?></p>
            <?php if(!empty($errors)): ?><ul class="error-details"><?php foreach($errors as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <div class="error-actions"><a class="button" href="/">Ke beranda</a><a class="button secondary" href="/jelajah">Jelajahi tempat</a></div>
            <?php if(!empty($debugException)&&$debugException instanceof Throwable): ?><details class="error-debug"><summary>Detail teknis (mode debug)</summary><pre><?= $e($debugException->getMessage()) ?></pre></details><?php endif; ?>
            <span class="error-footnote">Tidak perlu panik, kita bantu cari jalan kembali.</span>
        </div>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
