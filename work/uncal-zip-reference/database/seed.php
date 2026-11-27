<?php

// Jalankan: php database/seed.php  (mengosongkan data lalu mengisi data demo)
// Akun demo memakai kata sandi dari baris DEMO_PASSWORD di .env.

use App\Core\Database;
use App\Core\Env;
use App\Models\Admin;
use App\Models\Pengelola;
use App\Models\Wisatawan;

require dirname(__DIR__) . '/bootstrap/app.php';

$sandi = Env::get('DEMO_PASSWORD') ?: exit("Isi DEMO_PASSWORD di .env dulu.\n");
$db = Database::getInstance();
$pdo = $db->pdo();

$pdo->beginTransaction();
$pdo->exec('TRUNCATE users, kategori, keyword_blocklist, foto_listing RESTART IDENTITY CASCADE');

// Akun
$akun = [];
foreach ([
    [Admin::class, 'Rina Anggraini', 'admin@uncal.test', 'admin'],
    [Pengelola::class, 'Yayat Suryana', 'pengelola@uncal.test', 'pengelola'],
    [Wisatawan::class, 'Budi Santoso', 'wisatawan@uncal.test', 'wisatawan'],
] as [$class, $nama, $email, $role]) {
    $user = new $class(['nama' => $nama, 'email' => $email, 'role' => $role, 'no_hp' => '081234567890', 'email_verified_at' => date('c')]);
    $user->setPassword($sandi);
    $akun[$role] = $user->save();
}
$idAdmin = $db->query('INSERT INTO admin (id_user, nama, email) VALUES (?, ?, ?) RETURNING id_admin', [$akun['admin']->id(), 'Rina Anggraini', 'admin@uncal.test'])->fetchColumn();

// Kategori (SRS FR-02)
$kategori = [];
foreach (['Alam', 'Buatan', 'Religi/Budaya', 'Kuliner Khas'] as $nama) {
    $kategori[$nama] = $db->query('INSERT INTO kategori (nama_kategori) VALUES (?) RETURNING id_kategori', [$nama])->fetchColumn();
}

// Tempat wisata
$wisata = [
    ['Alam', 'Kebun Raya Bogor', 'Kebun botani tertua di Asia Tenggara dengan lebih dari 15.000 spesies tumbuhan.', 'Jl. Ir. H. Juanda No. 13, Paledang', 'Bogor Tengah', -6.5976, 106.7997, 'Setiap hari 07.00–18.00', 15500, 'Parkir luas, toilet, musala, kantin', null, 'Musala di area parkir'],
    ['Alam', 'Danau Situ Gede', 'Danau tenang di tepi hutan CIFOR, cocok untuk jalan pagi dan bersepeda.', 'Situ Gede', 'Bogor Barat', -6.5543, 106.7486, 'Setiap hari 06.00–18.00', 5000, 'Parkir, warung', null, null],
    ['Buatan', 'Taman Sempur', 'Taman kota untuk olahraga dan bersantai di pusat Bogor.', 'Jl. Jalak Harupat, Sempur', 'Bogor Tengah', -6.5899, 106.8013, 'Setiap hari 24 jam', 0, 'Jogging track, bangku', null, null],
    ['Religi/Budaya', 'Museum Zoologi Bogor', 'Koleksi spesimen satwa Indonesia, termasuk kerangka paus biru.', 'Jl. Ir. H. Juanda No. 9', 'Bogor Tengah', -6.6011, 106.7966, 'Setiap hari 08.00–16.00', 15500, 'Toilet', null, null],
    ['Religi/Budaya', 'Prasasti Batutulis', 'Situs prasasti peninggalan Kerajaan Pajajaran.', 'Jl. Batutulis', 'Bogor Selatan', -6.6255, 106.8095, 'Setiap hari 08.00–16.00', 5000, null, null, null],
];
$idWisata = [];
foreach ($wisata as [$kat, $nama, $desk, $alamat, $kec, $lat, $lng, $jam, $harga, $fas, $halal, $ibadah]) {
    $idWisata[$nama] = $db->query(
        'INSERT INTO tempat_wisata (id_kategori, id_admin, nama, deskripsi, alamat, kecamatan, latitude, longitude, jam_operasional, harga_tiket, status_verifikasi, fasilitas, status_halal, tempat_ibadah)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, TRUE, ?, ?, ?) RETURNING id_wisata',
        [$kategori[$kat], $idAdmin, $nama, $desk, $alamat, $kec, $lat, $lng, $jam, $harga, $fas, $halal, $ibadah]
    )->fetchColumn();
}
$db->query("INSERT INTO log_keramaian (id_wisata, status) VALUES (?, 'normal')", [$idWisata['Kebun Raya Bogor']]);

// UMKM
foreach ([
    ['Kuliner Khas', 'Asinan Gedung Dalam', 'Bogor Tengah', 'Rp20.000–Rp45.000', 'Kebun Raya Bogor', 'Halal'],
    ['Kuliner Khas', 'Roti Unyil Venus', 'Bogor Tengah', 'Rp2.000–Rp30.000', null, 'Halal'],
    ['Kuliner Khas', 'Saung Lesehan Bu Yayat', 'Bogor Selatan', 'Rp25.000–Rp60.000', null, null],
] as [$kat, $nama, $kec, $harga, $dekat, $halal]) {
    $db->query(
        'INSERT INTO umkm (id_kategori, id_admin, id_wisata, nama_usaha, alamat, kecamatan, latitude, longitude, rentang_harga, status_verifikasi, status_halal)
         VALUES (?, ?, ?, ?, ?, ?, -6.6, 106.8, ?, TRUE, ?)',
        [$kategori[$kat], $idAdmin, $dekat ? $idWisata[$dekat] : null, $nama, $kec . ', Kota Bogor', $kec, $harga, $halal]
    );
}

foreach (['kasar', 'penipu'] as $kata) {
    $db->query('INSERT INTO keyword_blocklist (kata, id_admin) VALUES (?, ?)', [$kata, $idAdmin]);
}

// Foto contoh dari Figma (W-01 Beranda & AD-05), hanya untuk listing yang punya foto di desain.
foreach (['Kebun Raya Bogor', 'Danau Situ Gede', 'Museum Zoologi Bogor', 'Prasasti Batutulis'] as $nama) {
    $db->query("INSERT INTO foto_listing (jenis_listing, id_listing, path_foto) VALUES ('wisata', ?, ?)", [$idWisata[$nama], '/uploads/listing/' . strtolower(str_replace(' ', '-', $nama)) . '.jpg']);
}
foreach (['Roti Unyil Venus' => 'roti-unyil-venus', 'Asinan Gedung Dalam' => 'asinan-gedung-dalam'] as $nama => $file) {
    $db->query("INSERT INTO foto_listing (jenis_listing, id_listing, path_foto) SELECT 'umkm', id_umkm, ? FROM umkm WHERE nama_usaha = ?", ["/uploads/listing/$file.jpg", $nama]);
}

$pdo->commit();
echo "Seed selesai: 3 akun, 4 kategori, " . count($wisata) . " wisata, 3 UMKM.\n";
