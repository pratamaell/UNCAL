<?php /** Ubah kata (tanpa frame Figma; memakai komponen Formulir/Input + Tombol). @var App\Models\KeywordBlocklist $item */ ?>
<form method="post" action="/admin/blocklist/<?= $item->id() ?>" class="form-listing" novalidate>
    <?= App\Core\Csrf::field() ?>
    <div class="input-grup<?= isset($errors['kata']) ? ' galat' : '' ?>">
        <label for="kata">Kata atau frasa</label>
        <div class="kolom"><input id="kata" type="text" name="kata" value="<?= e($old['kata'] ?? $item->kata) ?>" required <?= isset($errors['kata']) ? 'aria-invalid="true"' : '' ?>></div>
        <?php if (isset($errors['kata'])): ?>
            <p class="bantuan"><img src="/assets/img/ikon-eror.svg" width="16" height="16" alt=""><?= e($errors['kata']) ?></p>
        <?php endif; ?>
    </div>
    <button class="tombol tombol-penuh" type="submit">Simpan</button>
</form>
