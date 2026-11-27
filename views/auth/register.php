<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Daftar';require BASE_PATH.'/views/components/header.php'; ?>
<main class="layar layar-auth register-auth">
    <img class="ilustrasi" src="/assets/img/ilustrasi-daftar.svg" width="358" height="130" alt="Ilustrasi seorang pengguna melengkapi pendaftaran UNCAL">
    <div class="judul-layar"><span class="auth-eyebrow">GABUNG KOMUNITAS LOKAL</span><h1 class="t-display">Buat akun UNCAL</h1><p class="t-body">Simpan tempat favorit dan temukan pengalaman lokal di sekitarmu.</p></div>
    <form class="form-masuk register-form" action="/daftar" method="post">
        <?= Csrf::field() ?>
        <div class="isian-masuk">
            <div class="input-grup"><label for="nama">Nama</label><div class="kolom"><input id="nama" name="nama" maxlength="100" autocomplete="name" required></div></div>
            <div class="input-grup"><label for="email">Email</label><div class="kolom"><input id="email" name="email" type="email" autocomplete="email" required></div></div>
            <fieldset class="input-grup role-picker"><legend>Jenis akun</legend><div class="role-options"><label class="role-option"><input type="radio" name="role" value="wisatawan" checked><span>Wisatawan</span></label><label class="role-option"><input type="radio" name="role" value="pengelola"><span>Pengelola</span></label></div><span class="help">Pilih pengelola jika kamu mendaftarkan usaha atau tempat wisata.</span></fieldset>
            <div class="input-grup"><label for="password">Kata sandi</label><div class="kolom sandi"><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><button type="button" class="tombol-ikon" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><img src="/assets/img/ikon-mata-tutup.svg" width="22" height="22" alt=""></button></div><span class="help">Minimal 8 karakter.</span></div>
            <div class="input-grup"><label for="password_confirmation">Ulangi kata sandi</label><div class="kolom sandi"><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required><button type="button" class="tombol-ikon" data-password-toggle="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false"><img src="/assets/img/ikon-mata-tutup.svg" width="22" height="22" alt=""></button></div></div>
        </div>
        <button class="tombol tombol-penuh" type="submit">Buat akun</button>
    </form>
    <?php require BASE_PATH.'/views/components/google-auth-button.php'; ?>
    <p class="register-privacy">Dengan mendaftar, kamu setuju menggunakan data untuk layanan UNCAL.</p>
    <a class="tautan-bawah" href="/masuk">Sudah punya akun? <strong>Masuk</strong></a>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
