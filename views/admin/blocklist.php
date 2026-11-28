<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Daftar moderasi';require BASE_PATH.'/views/components/header.php'; ?>
<main class="wrap content">
    <section class="section-head"><div><a class="meta" href="/admin">← Kembali ke dasbor</a><div class="eyebrow">UNCAL · ADMIN</div><h1>Daftar kata moderasi</h1><p>Kata aktif akan diperiksa saat ulasan dikirim.</p></div></section>
    <section class="panel">
        <h2 class="t-judul-2">Tambah kata</h2>
        <form class="form-stack" method="post" action="/admin/blocklist"><?= Csrf::field() ?><div class="field"><label for="kata">Kata atau frasa</label><input id="kata" name="kata" maxlength="120" required placeholder="Masukkan kata untuk ditinjau"></div><button type="submit">Simpan kata</button></form>
    </section>
    <section class="panel">
        <h2 class="t-judul-2">Kata tersimpan <span class="badge"><?= count($items) ?></span></h2>
        <?php if(!$items): ?><div class="empty">Belum ada kata dalam daftar moderasi.</div><?php else: ?><ul class="daftar-item"><?php foreach($items as $item):$active=View::toBool($item['aktif']);$id=(int)$item['id_keyword']; ?><li class="item-listing"><img class="item-foto" src="/assets/img/ikon-menu-blocklist.svg" alt=""><div class="item-info"><span class="nama"><?= $e($item['kata']) ?></span><span class="meta"><?= $active?'Aktif untuk pemeriksaan ulasan':'Dinonaktifkan' ?></span></div><div class="blocklist-actions"><form method="post" action="/admin/blocklist/<?= $id ?>"><?= Csrf::field() ?><button class="<?= $active?'secondary':'ghost' ?>" type="submit"><?= $active?'Nonaktifkan':'Aktifkan' ?></button></form><form method="post" action="/admin/blocklist/<?= $id ?>/hapus" data-confirm-title="Hapus kata ini?" data-confirm="Kata ini akan dihapus permanen dari daftar moderasi dan tidak lagi diperiksa pada ulasan baru." data-confirm-accept="Ya, hapus kata"><?= Csrf::field() ?><button class="blocklist-delete" type="submit">Hapus</button></form></div></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
