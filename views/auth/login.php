<?php use App\Core\Csrf;use App\Core\View;$e=View::escape(...);$title='Masuk';require BASE_PATH.'/views/components/header.php'; ?>
<main class="layar layar-auth">
    <img class="ilustrasi" src="/assets/img/ilustrasi-masuk.svg" width="358" height="100" alt="Ilustrasi perjalanan dan tempat lokal">
    <div class="judul-layar"><h1 class="t-display">Masuk</h1><p class="t-body">Mulai jelajah agrowisata dan UMKM</p></div>
    <form class="form-masuk" action="/masuk" method="post">
        <?= Csrf::field() ?>
        <div class="isian-masuk">
            <div class="input-grup"><label for="email">Email</label><div class="kolom"><input id="email" name="email" type="email" autocomplete="email" required></div></div>
            <div class="input-grup"><label for="password">Kata sandi</label><div class="kolom sandi"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" class="tombol-ikon" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><img src="/assets/img/ikon-mata-tutup.svg" width="24" height="24" alt=""></button></div></div>
            <a class="tautan-kanan" href="/lupa-sandi">Lupa kata sandi?</a>
        </div>
        <button class="tombol tombol-penuh" type="submit">Masuk</button>
    </form>
    <?php $googleFlow='login';require BASE_PATH.'/views/components/google-auth-button.php'; ?>
    <a class="tautan-bawah" href="/daftar">Belum punya akun? <strong>Daftar</strong></a>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
