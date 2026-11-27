<?php
/**
 * Formulir listing (tambah/ubah). Tidak ada frame Figma; disusun dari komponen Formulir/Input, Tombol, Banner.
 * @var array $isian [nama => [label, tipe, aturan, opsi]] @var array $nilai @var array $old @var array $errors
 * @var string $aksi @var ?string $hapus
 */
?>
<?php if ($errors): ?>
    <div class="banner-umpan bahaya" role="alert">
        <img src="/assets/img/ikon-banner-bahaya.svg" width="24" height="24" alt="">
        <div><p><?= count($errors) ?> isian perlu diperbaiki</p><p>Periksa isian bertanda merah di bawah.</p></div>
    </div>
<?php endif; ?>
<form method="post" action="<?= e($aksi) ?>" class="form-listing" novalidate>
    <?= App\Core\Csrf::field() ?>
    <?php foreach ($isian as $nama => [$label, $tipe, $aturan]):
        $opsi = $isian[$nama][3] ?? [];
        $v = $old[$nama] ?? $nilai[$nama] ?? '';
        $wajib = str_contains($aturan, 'required');
        $galat = $errors[$nama] ?? null;
        $id = 'isian-' . $nama;
    ?>
        <div class="input-grup<?= $galat ? ' galat' : '' ?>">
            <label for="<?= $id ?>"><?= e($label) ?><?= $wajib ? '' : ' <span class="opsional">(opsional)</span>' ?></label>
            <div class="kolom<?= $tipe === 'textarea' ? ' area' : '' ?>">
                <?php if ($tipe === 'select'): ?>
                    <select id="<?= $id ?>" name="<?= $nama ?>" <?= $wajib ? 'required' : '' ?> <?= $galat ? 'aria-invalid="true"' : '' ?>>
                        <option value="">Pilih</option>
                        <?php foreach ($opsi as $ov => $ol): ?>
                            <option value="<?= e($ov) ?>" <?= (string) $ov === (string) $v ? 'selected' : '' ?>><?= e($ol) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($tipe === 'textarea'): ?>
                    <textarea id="<?= $id ?>" name="<?= $nama ?>" rows="3" <?= $galat ? 'aria-invalid="true"' : '' ?>><?= e($v) ?></textarea>
                <?php else: ?>
                    <input id="<?= $id ?>" type="text" name="<?= $nama ?>" value="<?= e($v) ?>"
                           <?= in_array($nama, ['latitude', 'longitude'], true) ? 'inputmode="decimal"' : '' ?>
                           <?= $wajib ? 'required' : '' ?> <?= $galat ? 'aria-invalid="true"' : '' ?>>
                <?php endif; ?>
            </div>
            <?php if ($galat): ?>
                <p class="bantuan"><img src="/assets/img/ikon-eror.svg" width="16" height="16" alt=""><?= e($galat) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <button class="tombol tombol-penuh" type="submit">Simpan</button>
</form>
<?php if ($hapus): ?>
    <form method="post" action="<?= e($hapus) ?>" onsubmit="return confirm('Hapus listing ini? Ulasan dan favoritnya ikut terhapus.')">
        <?= App\Core\Csrf::field() ?>
        <button class="tombol tombol-bahaya tombol-penuh" type="submit">Hapus listing</button>
    </form>
<?php endif; ?>
