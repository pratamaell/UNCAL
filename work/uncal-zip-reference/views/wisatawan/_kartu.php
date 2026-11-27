<?php
/**
 * Kartu Listing (besar/kecil) dan Kartu Baris dari komponen Figma.
 * @var App\Models\Listing $l @var string $varian 'besar' | 'kecil' | 'baris'
 */
$ikonKategori = ['Alam' => 'alam', 'Buatan' => 'buatan', 'Religi/Budaya' => 'religi', 'Kuliner Khas' => 'kuliner'];
$kat = $l->namaKategori();
$foto = $l->foto();
$href = $l->jenis() === 'wisata' ? '/wisata/' . $l->id() : null;
$tag = $href ? 'a' : 'div';
$favorit = '<span class="tombol-favorit" aria-hidden="true"><img src="/assets/img/ikon-favorit.svg" width="24" height="24" alt=""></span>';
$gambar = $foto
    ? '<img class="foto-isi" src="' . e($foto) . '" alt="">'
    : '<span class="foto-isi foto-kosong"><img src="/assets/img/ikon-' . ($ikonKategori[$kat] ?? 'alam') . '.svg" width="32" height="32" alt=""></span>';
?>
<?php if ($varian === 'baris'): ?>
<<?= $tag ?> class="kartu-baris"<?= $href ? ' href="' . $href . '"' : '' ?>>
    <span class="foto"><?= $gambar ?></span>
    <span class="info">
        <span class="label-aksen"><?= e($kat) ?></span>
        <span class="t-tebal elipsis"><?= e($l->nama()) ?></span>
        <span class="t-keterangan"><?= e($l->kecamatan) ?>, Kota Bogor</span>
        <span class="t-tebal"><?= e($l->harga()) ?></span>
    </span>
    <?= $favorit ?>
</<?= $tag ?>>
<?php else: ?>
<<?= $tag ?> class="kartu-listing <?= $varian ?>"<?= $href ? ' href="' . $href . '"' : '' ?>>
    <span class="foto">
        <?= $gambar ?>
        <?php if ($varian === 'besar' && $l->jam_operasional): ?>
            <span class="badge badge-tayang"><img src="/assets/img/ikon-jam.svg" width="16" height="16" alt=""><?= e($l->jam_operasional) ?></span>
        <?php else: ?><span></span><?php endif; ?>
        <?= $favorit ?>
    </span>
    <span class="info">
        <span class="<?= $varian === 'besar' ? 't-judul-2' : 't-tebal' ?> elipsis"><?= e($l->nama()) ?></span>
        <span class="t-keterangan elipsis"><?= e($l->kecamatan) ?>, Kota Bogor</span>
        <span class="t-tebal"><?= e($l->harga()) ?></span>
    </span>
</<?= $tag ?>>
<?php endif; ?>
