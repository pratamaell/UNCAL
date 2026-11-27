<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('BASE_PATH',dirname(__DIR__));
require BASE_PATH.'/app/Core/Autoloader.php';
\App\Core\Autoloader::register();
\App\Core\Env::load(BASE_PATH.'/.env');
$config=require BASE_PATH.'/config/database.php';
$dsn=sprintf('pgsql:host=%s;port=%s;dbname=postgres',$config['host'],$config['port']);
$admin=new PDO($dsn,$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$check=$admin->prepare('SELECT 1 FROM pg_database WHERE datname=:name');
$check->execute(['name'=>$config['database']]);
if($check->fetchColumn()){fwrite(STDOUT,"Database {$config['database']} sudah tersedia.\n");exit;}
if(!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/',$config['database'])){fwrite(STDERR,"Nama database tidak aman.\n");exit(1);}
$admin->exec('CREATE DATABASE "'.$config['database'].'" ENCODING \'UTF8\'');
fwrite(STDOUT,"Database {$config['database']} berhasil dibuat.\n");
