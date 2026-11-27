<?php
/** AD-06 isi: tambah kata, penjelasan FR-08, daftar kata. @var App\Models\KeywordBlocklist[] $kata */
$tanggal = fn (?string $t) => $t ? date('j/n/Y', strtotime($t)) : '-';
$terakhir = $kata ? max(array_map(fn ($k) => (string) $k->created_at, $kata)) : null;
?>
<form method="post" action="/admin/blocklist" class="tambah-kata" novalidate>
    <?= App\Core\Csrf::field() ?>
    <div class="input-grup<?= isset($errors['kata']) ? ' galat' : '' ?>">
        <label for="kata-baru">Tambah kata atau frasa</label>
        <div class="kolom"><input id="kata-baru" type="text" name="kata" value="<?= e($old['kata'] ?? '') ?>" required <?= isset($errors['kata']) ? 'aria-invalid="true"' : '' ?>></div>
        <?php if (isset($errors['kata'])): ?>
            <p class="bantuan"><img src="/assets/img/ikon-eror.svg" width="16" height="16" alt=""><?= e($errors['kata']) ?></p>
        <?php endif; ?>
    </div>
    <button class="tombol" type="submit">Tambah</button>
</form>
<p class="penjelasan">
    <img src="/assets/img/ikon-info.svg" width="20" height="20" alt="">
    <span>Ulasan yang memuat kata di daftar ini ditolak otomatis dan penulis diminta mengubahnya (FR-08).</span>
</p>
<section class="daftar-kata" aria-labelledby="judul-daftar-kata">
    <div class="kepala">
        <h2 class="t-tebal" id="judul-daftar-kata">Daftar kata (<?= count($kata) ?>)</h2>
        <?php if ($terakhir): ?><p class="t-keterangan">Terakhir diubah <?= $tanggal($terakhir) ?></p><?php endif; ?>
    </div>
    <?php if (!$kata): ?><p class="t-body">Belum ada kata di blocklist.</p><?php endif; ?>
    <?php foreach ($kata as $k): ?>
        <div class="baris-kata">
            <a href="/admin/blocklist/<?= $k->id() ?>/ubah">
                <span class="t-tebal"><?= e($k->kata) ?></span>
                <span class="t-keterangan">Ditambahkan <?= $tanggal($k->created_at) ?></span>
            </a>
            <form method="post" action="/admin/blocklist/<?= $k->id() ?>/hapus" onsubmit="return confirm('Hapus kata ini dari blocklist?')">
                <?= App\Core\Csrf::field() ?>
                <button class="tombol-ikon" type="submit" aria-label="Hapus &quot;<?= e($k->kata) ?>&quot;"><img src="/assets/img/ikon-hapus.svg" width="24" height="24" alt=""></button>
            </form>
        </div>
    <?php endforeach; ?>
</section>
