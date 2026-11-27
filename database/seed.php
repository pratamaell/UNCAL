<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap/app.php';

$db = \App\Core\Database::connection();
$adminId = $db->query("SELECT id_admin FROM admin WHERE email = 'admin@uncal.id' LIMIT 1")->fetchColumn();
if (!$adminId) $adminId = $db->query('SELECT id_admin FROM admin ORDER BY id_admin LIMIT 1')->fetchColumn();
if (!$adminId) { fwrite(STDERR, "Buat akun admin lebih dulu: php database/create_admin.php\n"); exit(1); }

$categories = [];
foreach ($db->query('SELECT id_kategori,nama_kategori FROM kategori')->fetchAll() as $row) $categories[$row['nama_kategori']] = (int) $row['id_kategori'];
$samples = [
    ['wisata', 'Kebun Raya Bogor', 'Wisata Alam', 25000, 25000, 'Taman botani bersejarah dengan jalur teduh dan koleksi tumbuhan tropis.', 'Bogor Tengah'],
    ['wisata', 'Museum Zoologi', 'Wisata Budaya', 10000, 10000, 'Museum sejarah alam dengan koleksi fauna Nusantara.', 'Bogor Tengah'],
    ['wisata', 'Danau Situ Gede', 'Wisata Alam', 5000, 5000, 'Danau tenang di tepi hutan CIFOR, cocok untuk jalan pagi dan bersepeda.', 'Bogor Barat'],
    ['wisata', 'Prasasti Batutulis', 'Wisata Budaya', 5000, 5000, 'Situs prasasti peninggalan Kerajaan Pajajaran.', 'Bogor Selatan'],
    ['umkm', 'Warung Sunda Pak Yayat', 'Kuliner', 10000, 35000, 'Masakan rumahan Sunda dengan pilihan lauk dan sayuran lokal.', 'Bogor Barat'],
    ['umkm', 'Kriya Bambu Bogor', 'Kerajinan', 25000, 150000, 'Kerajinan bambu buatan perajin lokal Bogor.', 'Bogor Selatan'],
    ['umkm', 'Asinan Gedung Dalam', 'Kuliner', 20000, 45000, 'Asinan khas Bogor dengan sayuran segar dan bumbu kacang.', 'Bogor Tengah'],
    ['umkm', 'Roti Unyil Venus', 'Kuliner', 2000, 30000, 'Roti mungil aneka rasa yang dibuat oleh usaha lokal Bogor.', 'Bogor Tengah'],
];

$db->beginTransaction();
try {
    foreach ($samples as [$type, $name, $category, $min, $max, $description, $district]) {
        if (!isset($categories[$category])) continue;
        $table = $type === 'wisata' ? 'tempat_wisata' : 'umkm';
        $nameColumn = $type === 'wisata' ? 'nama' : 'nama_usaha';
        $idColumn = $type === 'wisata' ? 'id_wisata' : 'id_umkm';
        $check = $db->prepare("SELECT {$idColumn} FROM {$table} WHERE {$nameColumn} = :name LIMIT 1");
        $check->execute(['name' => $name]);
        if ($check->fetchColumn()) continue;
        if ($type === 'wisata') {
            $insert = $db->prepare("INSERT INTO tempat_wisata(nama,harga_tiket,id_kategori,id_admin,status_verifikasi,deskripsi,kecamatan,crowd_status,crowd_updated_at) VALUES(:name,:price,:category,:admin,'terverifikasi',:description,:district,'normal',now())");
            $insert->execute(['name'=>$name,'price'=>$min,'category'=>$categories[$category],'admin'=>$adminId,'description'=>$description,'district'=>$district]);
        } else {
            $insert = $db->prepare("INSERT INTO umkm(nama_usaha,kontak,id_kategori,id_admin,status_verifikasi,deskripsi,kecamatan,harga_min,harga_max,harga_diketahui) VALUES(:name,'Kontak belum dicantumkan',:category,:admin,'terverifikasi',:description,:district,:min,:max,true)");
            $insert->execute(['name'=>$name,'category'=>$categories[$category],'admin'=>$adminId,'description'=>$description,'district'=>$district,'min'=>$min,'max'=>$max]);
        }
    }
    $photoFiles = [
        'wisata' => ['Kebun Raya Bogor'=>'kebun-raya-bogor.jpg','Museum Zoologi'=>'museum-zoologi-bogor.jpg','Danau Situ Gede'=>'danau-situ-gede.jpg','Prasasti Batutulis'=>'prasasti-batutulis.jpg'],
        'umkm' => ['Asinan Gedung Dalam'=>'asinan-gedung-dalam.jpg','Roti Unyil Venus'=>'roti-unyil-venus.jpg'],
    ];
    foreach ($photoFiles as $type => $photoMap) {
        $table = $type === 'wisata' ? 'tempat_wisata' : 'umkm';
        $nameColumn = $type === 'wisata' ? 'nama' : 'nama_usaha';
        $idColumn = $type === 'wisata' ? 'id_wisata' : 'id_umkm';
        foreach ($photoMap as $name => $file) {
            $lookup = $db->prepare("SELECT {$idColumn} FROM {$table} WHERE {$nameColumn}=:name LIMIT 1");
            $lookup->execute(['name' => $name]);
            $targetId = $lookup->fetchColumn();
            $path = '/uploads/listing/' . $file;
            if (!$targetId || !is_file(dirname(__DIR__) . '/public' . $path)) continue;
            $photo = $db->prepare('SELECT 1 FROM listing_foto WHERE jenis=:type AND target_id=:id AND path=:path LIMIT 1');
            $photo->execute(['type'=>$type,'id'=>$targetId,'path'=>$path]);
            if (!$photo->fetchColumn()) {
                $insertPhoto = $db->prepare('INSERT INTO listing_foto(jenis,target_id,path,alt_text,urutan) VALUES(:type,:id,:path,:alt,0)');
                $insertPhoto->execute(['type'=>$type,'id'=>$targetId,'path'=>$path,'alt'=>'Foto ' . $name]);
            }
        }
    }
    $db->commit();
} catch (Throwable $exception) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "Seed gagal: {$exception->getMessage()}\n");
    exit(1);
}
fwrite(STDOUT, "Contoh listing UNCAL tersedia. Seed aman dijalankan ulang.\n");
