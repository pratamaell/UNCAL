<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Preferensi awal';require BASE_PATH.'/views/components/header.php';$icons=['Wisata Alam'=>'alam','Kerajinan'=>'buatan','Wisata Budaya'=>'religi','Kuliner'=>'kuliner']; ?>
<main class="wrap content onboarding-page">
    <form class="onboarding-wizard" method="post" action="/onboarding" data-onboarding-wizard>
        <?= Csrf::field() ?>
        <header class="onboarding-header">
            <div class="onboarding-header-row"><a class="onboarding-brand" href="/" aria-label="Kembali ke beranda"><img src="/assets/img/logo-uncal.svg" alt=""><span>UNCAL</span></a><button class="onboarding-skip" type="submit" name="skip" value="1" formnovalidate>Lewati</button></div>
            <div class="onboarding-progress-label" data-onboarding-progress-label>Langkah 1 dari 3</div>
            <div class="onboarding-progress" aria-label="Progres onboarding"><span class="is-current" data-onboarding-progress="1"></span><span data-onboarding-progress="2"></span><span data-onboarding-progress="3"></span></div>
        </header>
        <section class="onboarding-step is-active" data-onboarding-step="1">
            <span class="onboarding-step-kicker">BIAR LEBIH PERSONAL</span><h1>Kamu suka wisata apa?</h1><p>Pilih satu atau beberapa. Pilihan ini bisa diubah nanti di Profil.</p>
            <fieldset class="onboarding-category-list"><legend class="sr-only">Kategori yang disukai</legend><?php foreach($categories as $category):$name=(string)$category['nama_kategori'];$icon=$icons[$name]??'alam'; ?><label class="onboarding-category"><input type="checkbox" name="kategori_ids[]" value="<?= (int)$category['id_kategori'] ?>"><span class="onboarding-category-icon"><img src="/assets/img/ikon-<?= $e($icon) ?>.svg" alt=""></span><span><?= $e(match($name){'Wisata Alam'=>'Alam','Kerajinan'=>'Buatan','Wisata Budaya'=>'Religi/Budaya','Kuliner'=>'Kuliner Khas',default=>$name}) ?></span></label><?php endforeach; ?></fieldset>
        </section>
        <section class="onboarding-step" data-onboarding-step="2">
            <span class="onboarding-step-kicker">SESUAIKAN DENGAN RENCANAMU</span><h1>Berapa budget per orang?</h1><p>Untuk tiket masuk atau sekali makan. Dipakai untuk mengurutkan rekomendasi.</p>
            <fieldset class="onboarding-budget-list"><legend class="sr-only">Kisaran budget</legend>
                <label class="onboarding-budget-option"><input type="radio" name="budget_range" value="under20"><span class="onboarding-radio"></span><span class="onboarding-budget-copy"><strong>Di bawah Rp20.000</strong><small>Termasuk tempat gratis</small></span></label>
                <label class="onboarding-budget-option"><input type="radio" name="budget_range" value="20to50" checked><span class="onboarding-radio"></span><span class="onboarding-budget-copy"><strong>Rp20.000–Rp50.000</strong><small>Pilihan paling umum</small></span></label>
                <label class="onboarding-budget-option"><input type="radio" name="budget_range" value="over50"><span class="onboarding-radio"></span><span class="onboarding-budget-copy"><strong>Di atas Rp50.000</strong><small>Aktivitas dan pengalaman khusus</small></span></label>
                <label class="onboarding-budget-option"><input type="radio" name="budget_range" value="any"><span class="onboarding-radio"></span><span class="onboarding-budget-copy"><strong>Bebas, tampilkan semua</strong><small>Belum ingin membatasi budget</small></span></label>
            </fieldset>
        </section>
        <section class="onboarding-step" data-onboarding-step="3">
            <span class="onboarding-step-kicker">SEDIKIT LAGI</span><h1>Mau jelajah area mana?</h1><p>Kami bisa memprioritaskan tempat yang lebih dekat. Bagian ini boleh dikosongkan.</p>
            <label class="onboarding-location-field" for="onboarding-kecamatan"><span>Kecamatan pilihan <small>Opsional</small></span><input id="onboarding-kecamatan" type="text" name="kecamatan" maxlength="100" autocomplete="address-level3" placeholder="Contoh: Bogor Tengah"><small>Rekomendasi tetap mencakup semua area Bogor.</small></label>
        </section>
        <footer class="onboarding-actions"><button class="onboarding-back" type="button" data-onboarding-back hidden>Kembali</button><button class="onboarding-next" type="button" data-onboarding-next hidden>Lanjut</button><button class="onboarding-finish" type="submit">Mulai jelajah</button></footer>
    </form>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
