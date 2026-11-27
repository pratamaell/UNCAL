<?php

// Jalankan: php database/migrate.php
// Setiap file .sql di migrations/ dijalankan sekali, berurutan, dalam satu transaksi per file.

use App\Core\Database;

require dirname(__DIR__) . '/bootstrap/app.php';

$pdo = Database::getInstance()->pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (nama VARCHAR(255) PRIMARY KEY, dijalankan_at TIMESTAMPTZ NOT NULL DEFAULT now())');
$sudah = $pdo->query('SELECT nama FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $nama = basename($file);
    if (in_array($nama, $sudah, true)) {
        continue;
    }
    $pdo->beginTransaction();
    try {
        $pdo->exec(file_get_contents($file));
        $pdo->prepare('INSERT INTO schema_migrations (nama) VALUES (?)')->execute([$nama]);
        $pdo->commit();
        echo "OK   $nama\n";
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, "GAGAL $nama: {$e->getMessage()}\n");
        exit(1);
    }
}
echo "Migrasi selesai.\n";
