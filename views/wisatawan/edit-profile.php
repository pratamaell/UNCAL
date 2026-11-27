<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Edit profil';require BASE_PATH.'/views/components/header.php'; ?>
<main class="wrap content profile-edit-page">
    <a class="tourist-back-link" href="/profil" data-smart-back>← Kembali</a>
    <section class="form-card profile-edit-card">
        <div class="eyebrow">Akun Anda</div>
        <h1>Edit profil</h1>
        <p class="meta">Perbarui foto dan nama yang ditampilkan di UNCAL.</p>
        <form class="form-stack" method="post" action="/profil/edit" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <div class="field profile-photo-field">
                <label for="foto">Foto profil</label>
                <div class="profile-photo-preview"><?php if(!empty($profile['profile_photo_path'])): ?><img src="<?= $e($profile['profile_photo_path']) ?>" alt="Foto profil saat ini"><?php else: ?><span><?= $e(mb_strtoupper(mb_substr((string)$profile['nama'],0,1))) ?></span><?php endif; ?></div>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                <small class="help">JPG, PNG, atau WebP. Maksimal 5 MB.</small>
            </div>
            <div class="field">
                <label for="nama">Nama</label>
                <input id="nama" name="nama" type="text" maxlength="100" autocomplete="name" value="<?= $e($profile['nama']) ?>" required>
            </div>
            <div class="field">
                <label for="email">Alamat email</label>
                <input id="email" type="email" value="<?= $e($profile['email']) ?>" readonly aria-describedby="email-note">
                <small id="email-note" class="help">Email dipakai untuk masuk dan verifikasi akun, jadi belum dapat diubah di sini.</small>
            </div>
            <div class="profile-edit-actions">
                <a class="button secondary" href="/profil">Batal</a>
                <button type="submit">Simpan perubahan</button>
            </div>
        </form>
    </section>
    <section class="form-card profile-edit-card profile-password-card">
        <div class="eyebrow">Keamanan</div>
        <h2>Ganti kata sandi</h2>
        <p class="meta">Masukkan kata sandi saat ini untuk mengonfirmasi perubahan.</p>
        <form class="form-stack" method="post" action="/profil/kata-sandi">
            <?= Csrf::field() ?>
            <div class="field"><label for="password_saat_ini">Kata sandi saat ini</label><input id="password_saat_ini" name="password_saat_ini" type="password" autocomplete="current-password" required></div>
            <div class="field"><label for="password_baru">Kata sandi baru</label><input id="password_baru" name="password_baru" type="password" minlength="8" autocomplete="new-password" required><small class="help">Minimal 8 karakter.</small></div>
            <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
            <div class="profile-edit-actions"><button type="submit">Ganti kata sandi</button></div>
        </form>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
