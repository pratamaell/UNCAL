<?php use App\Core\View;$e=View::escape(...);$title='Katalog listing';require BASE_PATH.'/views/components/header.php'; ?>
<main class="wrap content admin-page">
    <section class="section-head">
        <div><p class="eyebrow">RUANG ADMIN · KATALOG</p><h1>Katalog listing</h1><p class="meta">Kelola data dan status listing. Perubahan langsung oleh admin tercatat di riwayat keputusan.</p></div><div class="actions"><a class="button secondary" href="/admin/kategori">Kelola kategori</a><a class="button" href="/admin/listing/baru">Tambah listing</a></div>
    </section>
    <section class="panel">
        <form class="admin-listing-filters" method="get" action="/admin/listing">
            <label class="field"><span>Cari nama listing</span><input type="search" name="q" value="<?= $e($q) ?>" placeholder="Contoh: Kebun Raya Bogor"></label>
            <div class="field"><label for="listing-status">Status</label><div class="admin-status-select" data-custom-select>
                <select id="listing-status" name="status"><option value="">Semua status</option><option value="pending" <?= $status==='pending'?'selected':'' ?>>Menunggu verifikasi</option><option value="terverifikasi" <?= $status==='terverifikasi'?'selected':'' ?>>Terverifikasi</option><option value="ditolak" <?= $status==='ditolak'?'selected':'' ?>>Ditolak</option><option value="dihapus" <?= $status==='dihapus'?'selected':'' ?>>Arsip dihapus</option></select>
                <button class="admin-select-trigger" type="button" aria-haspopup="listbox" aria-controls="listing-status-options" aria-expanded="false" aria-label="Pilih status listing" hidden><span data-select-label></span><i aria-hidden="true"></i></button>
                <div class="admin-select-menu" id="listing-status-options" role="listbox" tabindex="-1" hidden></div>
            </div></div>
            <button type="submit">Terapkan</button>
            <?php if($q!==''||$status!==''): ?><a class="button ghost" href="/admin/listing">Reset</a><?php endif; ?>
        </form>
        <p class="help"><?= number_format($paginator->total,0,',','.') ?> listing ditemukan</p>
        <?php if(!$items): ?><div class="empty">Belum ada listing yang sesuai pencarian.</div><?php else: ?>
            <div class="table-wrap"><table class="table queue-table"><thead><tr><th>Listing</th><th>Jenis</th><th>Kategori</th><th>Status</th><th>Dilihat</th><th>Aksi</th></tr></thead><tbody>
                <?php foreach($items as $item): ?><tr><td><strong><?= $e($item['nama']) ?></strong><?php if($item['kecamatan']): ?><br><small><?= $e($item['kecamatan']) ?></small><?php endif; ?></td><td><?= $item['jenis']==='wisata'?'Wisata':'UMKM' ?></td><td><?= $e($item['nama_kategori']) ?></td><td><span class="badge <?= $item['archived_at']!==null?'pending':($item['status']==='terverifikasi'?'':'pending') ?>"><?= $item['archived_at']!==null?'Dihapus dari situs':$e(['pending'=>'Menunggu','terverifikasi'=>'Terbit','ditolak'=>'Ditolak'][$item['status']]??$item['status']) ?></span></td><td><?= number_format((int)$item['dilihat_count'],0,',','.') ?></td><td><a class="button secondary" href="/admin/listing/<?= $e($item['jenis']) ?>/<?= (int)$item['id'] ?>">Lihat detail</a></td></tr><?php endforeach; ?>
            </tbody></table></div>
            <?php if($paginator->pages()>1):$baseParams=array_filter(['q'=>$q,'status'=>$status]); ?><nav class="admin-listing-pagination" aria-label="Halaman listing"><span>Halaman <?= $paginator->page ?> dari <?= $paginator->pages() ?></span><div><?php if($paginator->page>1): ?><a class="button secondary" href="/admin/listing?<?= $e(http_build_query([...$baseParams,'page'=>$paginator->page-1])) ?>">Sebelumnya</a><?php endif; ?><?php if($paginator->page<$paginator->pages()): ?><a class="button secondary" href="/admin/listing?<?= $e(http_build_query([...$baseParams,'page'=>$paginator->page+1])) ?>">Berikutnya</a><?php endif; ?></div></nav><?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
