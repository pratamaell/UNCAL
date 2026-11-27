<?php
/** A-02 Masuk (Figma 4035:16), A-02b peran Pengelola (4184:6106), A-03 galat (4035:71). */
$gagal = !empty($errors['umum']);
$peran = $old['peran'] ?? 'wisatawan';
?>
<main class="layar layar-auth">
    <?php if (!$gagal): ?>
        <img class="ilustrasi" src="/assets/img/ilustrasi-masuk.svg" width="358" height="100" alt="">
    <?php endif; ?>
    <div class="judul-layar">
        <h1 class="t-display">Masuk</h1>
        <p class="t-body">Mulai jelajah agrowisata dan UMKM</p>
    </div>

    <?php if ($gagal): ?>
        <div class="banner-umpan bahaya" role="alert">
            <img src="/assets/img/ikon-banner-bahaya.svg" width="24" height="24" alt="">
            <div>
                <p><?= e($errors['umum']) ?></p>
                <p>Periksa lagi, atau pilih Lupa kata sandi untuk mengatur ulang.</p>
            </div>
        </div>
    <?php elseif (!empty($pesan)): ?>
        <div class="banner-umpan" role="status"><p><?= e($pesan) ?></p></div>
    <?php endif; ?>

    <form method="post" action="/masuk" class="form-masuk" novalidate>
        <?= App\Core\Csrf::field() ?>
        <fieldset class="segmen-grup">
            <legend class="sr-only">Masuk sebagai</legend>
            <div class="segmen">
            <?php /* shortcut: peran hanya pilihan tampilan; akun dikenali dari email. Pakai di server jika SRS meminta login per peran. */ ?>
            <label><input type="radio" name="peran" value="wisatawan" <?= $peran !== 'pengelola' ? 'checked' : '' ?>>Wisatawan</label>
            <label><input type="radio" name="peran" value="pengelola" <?= $peran === 'pengelola' ? 'checked' : '' ?>>Pengelola</label>
            </div>
        </fieldset>

        <div class="isian-masuk">
            <div class="input-grup<?= isset($errors['email']) ? ' galat' : '' ?>">
                <label for="email">Email</label>
                <div class="kolom">
                    <input id="email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required
                           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-galat"' : '' ?>>
                </div>
                <?php if (isset($errors['email'])): ?>
                    <p class="bantuan" id="email-galat"><img src="/assets/img/ikon-eror.svg" width="16" height="16" alt=""><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>
            <div class="input-grup<?= isset($errors['password']) || $gagal ? ' galat' : '' ?>">
                <label for="password">Kata sandi</label>
                <div class="kolom sandi">
                    <input id="password" type="password" name="password" autocomplete="current-password" required
                           <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-galat"' : '' ?>>
                    <button type="button" class="tombol-ikon" id="lihat-sandi" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <img src="/assets/img/ikon-mata-tutup.svg" width="24" height="24" alt="">
                    </button>
                </div>
                <?php if (isset($errors['password'])): ?>
                    <p class="bantuan" id="password-galat"><img src="/assets/img/ikon-eror.svg" width="16" height="16" alt=""><?= e($errors['password']) ?></p>
                <?php endif; ?>
            </div>
            <?php /* Lupa kata sandi & Daftar ada di Figma, halamannya belum dibuat (Tahap 3). */ ?>
            <a class="tautan-kanan" aria-disabled="true">Lupa kata sandi?</a>
        </div>

        <button class="tombol tombol-penuh" type="submit">Masuk</button>
    </form>

    <a class="tautan-bawah" aria-disabled="true">Belum punya akun? <strong>Daftar</strong></a>
</main>
<script>
document.getElementById('lihat-sandi').addEventListener('click', function () {
    var input = document.getElementById('password'), tampil = input.type === 'password';
    input.type = tampil ? 'text' : 'password';
    this.setAttribute('aria-pressed', String(tampil));
    this.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});
</script>
