<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
$db=\App\Core\Database::connection();
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (migration VARCHAR(255) PRIMARY KEY, executed_at TIMESTAMPTZ NOT NULL DEFAULT now())');
$files=glob(__DIR__.'/migrations/*.sql')?:[];sort($files,SORT_STRING);
$ledger=$db->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
if((int)$ledger===0){$required=['users','admin','kategori','tempat_wisata','umkm','ulasan','favorit'];$found=0;$exists=$db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=current_schema() AND table_name=:name');foreach($required as $table){$exists->execute(['name'=>$table]);if($exists->fetchColumn())$found++;}if($found===count($required)){$db->prepare('INSERT INTO schema_migrations(migration) VALUES(:name) ON CONFLICT DO NOTHING')->execute(['name'=>'001_initial_schema.sql']);echo "Gunakan skema ERD yang sudah ada sebagai baseline.\n";}}
foreach($files as $file){$name=basename($file);$check=$db->prepare('SELECT 1 FROM schema_migrations WHERE migration=:name');$check->execute(['name'=>$name]);if($check->fetchColumn()){echo "Lewati {$name}\n";continue;}
try{$db->beginTransaction();$db->exec((string)file_get_contents($file));$q=$db->prepare('INSERT INTO schema_migrations(migration) VALUES(:name)');$q->execute(['name'=>$name]);$db->commit();echo "Berhasil: {$name}\n";}catch(Throwable $e){if($db->inTransaction())$db->rollBack();fwrite(STDERR,"Gagal {$name}: {$e->getMessage()}\n");exit(1);}}
