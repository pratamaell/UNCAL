<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Preferensi rekomendasi';require BASE_PATH.'/views/components/header.php';$selected=$preferences['kategori_ids']??[]; ?>
<main class="wrap content preferences-page">
    <a class="tourist-back-link" href="/profil" data-smart-back>← Kembali</a>
    <section class="form-card preferences-card">
        <header class="preferences-heading">
            <span class="eyebrow">Untuk Anda</span>
            <h1>Atur rekomendasi</h1>
            <p>Sesuaikan tempat yang muncul berdasarkan minat dan anggaran Anda.</p>
        </header>
        <form class="form-stack preferences-form" method="post" action="/preferensi">
            <?= Csrf::field() ?>
            <fieldset class="preferences-categories">
                <legend>Kategori yang Anda minati</legend>
                <p class="preferences-help">Pilih satu atau beberapa kategori.</p>
                <div class="preferences-category-grid">
                    <?php foreach($categories as $category): ?>
                    <label class="preferences-choice">
                        <input type="checkbox" name="kategori_ids[]" value="<?= (int)$category['id_kategori'] ?>" <?= in_array((int)$category['id_kategori'],array_map('intval',$selected),true)?'checked':'' ?>>
                        <span><?= $e($category['nama_kategori']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="preferences-budget-grid">
                <div class="field"><label for="budget_min">Budget minimum (Rp)</label><input id="budget_min" name="budget_min" type="number" min="0" value="<?= $e($preferences['budget_min']??0) ?>" placeholder="Contoh: 0"></div>
                <div class="field"><label for="budget_max">Budget maksimum (Rp)</label><input id="budget_max" name="budget_max" type="number" min="0" value="<?= $e($preferences['budget_max']??'') ?>" placeholder="Contoh: 100000"></div>
            </div>
            <div class="field preferences-location"><label for="kecamatan">Kecamatan pilihan <span>(opsional)</span></label><input id="kecamatan" name="kecamatan" maxlength="100" value="<?= $e($preferences['kecamatan']??'') ?>" placeholder="Contoh: Bogor Tengah"><small class="preferences-help">Isi kecamatan jika ingin memprioritaskan tempat di area tertentu.</small></div>
            <button class="preferences-submit" type="submit">Simpan preferensi</button>
        </form>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
