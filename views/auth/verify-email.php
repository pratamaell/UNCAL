<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
$e=View::escape(...);
$title='Cek email';
$emailDomain=strtolower(substr(strrchr((string)$email,'@')?:'',1));
$mailLinks=[
    'gmail.com'=>'https://mail.google.com/',
    'googlemail.com'=>'https://mail.google.com/',
    'outlook.com'=>'https://outlook.live.com/mail/0/',
    'hotmail.com'=>'https://outlook.live.com/mail/0/',
    'live.com'=>'https://outlook.live.com/mail/0/',
    'yahoo.com'=>'https://mail.yahoo.com/',
    'icloud.com'=>'https://www.icloud.com/mail/',
];
$mailUrl=$mailLinks[$emailDomain]??null;
$nextStep=($role??Auth::role())==='pengelola'
    ?'Setelah email terverifikasi, kamu bisa lanjut ke dasbor pengelola.'
    :'Setelah email terverifikasi, kamu akan mengatur preferensi sebelum mulai menjelajah.';
require BASE_PATH.'/views/components/header.php';
?>
<main class="wrap content verification-page">
    <section class="verification-card panel" aria-labelledby="verification-title">
        <span class="verification-icon" aria-hidden="true"><img src="/assets/img/lucide-mail.svg" alt=""></span>
        <p class="eyebrow">SATU LANGKAH LAGI</p>
        <h1 id="verification-title">Verifikasi email kamu</h1>
        <p class="verification-intro">Tautan konfirmasi sudah dikirim ke:</p>
        <div class="verification-address"><strong><?= $e($email) ?></strong></div>

        <ol class="verification-steps">
            <li><span>1</span><div><strong>Buka kotak masuk</strong><small>Cek juga folder spam atau promosi.</small></div></li>
            <li><span>2</span><div><strong>Klik tautan verifikasi</strong><small>Tautan berlaku selama 24 jam.</small></div></li>
        </ol>

        <p class="verification-next-step"><strong>Setelah itu</strong><?= $e($nextStep) ?></p>
        <?php if($mailUrl): ?><a class="button verification-open-mail" href="<?= $e($mailUrl) ?>" target="_blank" rel="noopener">Buka aplikasi email <span aria-hidden="true">↗</span></a><?php endif; ?>
        <a class="verification-check-link" href="/verifikasi" data-verification-check>Cek status verifikasi</a>
        <p class="verification-live-status" data-verification-live-status role="status" aria-live="polite">Kami akan mengecek otomatis setelah tautan di email dibuka.</p>
        <div class="verification-resend"><span>Belum menerima email?</span><form method="post" action="/verifikasi/kirim-ulang"><?= Csrf::field() ?><button type="submit">Kirim ulang tautan</button></form></div>
        <details class="verification-help"><summary>Masih belum menemukan email?</summary><ul><li>Pastikan alamat email di atas sudah benar, lalu periksa folder spam atau promosi.</li><li>Tautan kirim ulang dibatasi satu kali per menit.</li><li>Untuk email lokal saat pengembangan, tautan tersedia di <code>storage/logs/mail.log</code>.</li></ul></details>
    </section>
</main>
<?php require BASE_PATH.'/views/components/footer.php'; ?>
