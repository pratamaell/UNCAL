<?php /** AD-01 isi: sapaan + ringkasan antrean (angka asli dari DB). @var App\Models\Admin $admin @var int $klaim @var int $perubahan */ ?>
<div class="judul-layar">
    <h2 class="t-judul-1">Halo, <?= e($admin->nama) ?></h2>
    <p class="t-body">Antrean yang perlu kamu tinjau hari ini.</p>
</div>
<div class="ringkasan">
    <div class="kartu-stat"><p class="t-keterangan">Klaim menunggu</p><p class="angka"><?= $klaim ?></p></div>
    <div class="kartu-stat"><p class="t-keterangan">Perubahan listing</p><p class="angka"><?= $perubahan ?></p></div>
</div>
