<?php

// Jalankan: php tests/run.php  (butuh database yang sudah di-seed)

use App\Core\Exceptions\ValidationException;
use App\Core\Validator;
use App\Models\Admin;
use App\Models\Pengelola;
use App\Models\TempatWisata;
use App\Models\User;
use App\Models\Wisatawan;

require dirname(__DIR__) . '/bootstrap/app.php';

$gagal = 0;
function uji(string $nama, bool $hasil): void
{
    global $gagal;
    echo ($hasil ? 'LULUS ' : 'GAGAL ') . $nama . "\n";
    $gagal += $hasil ? 0 : 1;
}

// Polymorphism: satu tabel users -> class berbeda per role
uji('admin dimuat sebagai Admin', User::findByEmail('admin@uncal.test') instanceof Admin);
uji('pengelola dimuat sebagai Pengelola', User::findByEmail('PENGELOLA@uncal.test ') instanceof Pengelola);
uji('wisatawan dimuat sebagai Wisatawan', User::findByEmail('wisatawan@uncal.test') instanceof Wisatawan);

// Encapsulation: hash password tidak ikut toArray(), tapi bisa diverifikasi
$w = User::findByEmail('wisatawan@uncal.test');
uji('toArray tanpa password', !array_key_exists('password', $w->toArray()));
uji('password salah ditolak', !$w->checkPassword('salah'));

// Hak edit listing berbeda per peran (FR-09)
$listing = TempatWisata::all()[0];
uji('wisatawan tidak bisa edit', !$w->bisaEditListing($listing));
uji('admin bisa edit', User::findByEmail('admin@uncal.test')->bisaEditListing($listing));
uji('pengelola tidak bisa edit listing yang belum diklaimnya', !User::findByEmail('pengelola@uncal.test')->bisaEditListing($listing));

// FR-04: field kosong tampil "Belum tersedia"
uji('field kosong -> Belum tersedia', $listing->tampil('status_halal') === 'Belum tersedia');

// Validator
try {
    Validator::validate(['email' => 'bukan-email'], ['email' => 'required|email', 'nama' => 'required']);
    uji('validator menolak data salah', false);
} catch (ValidationException $e) {
    uji('validator menolak data salah', isset($e->errors['email'], $e->errors['nama']));
}

echo $gagal ? "\n$gagal uji gagal.\n" : "\nSemua uji lulus.\n";
exit($gagal ? 1 : 0);
