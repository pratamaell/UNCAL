<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap/app.php';
$nameValue=getenv('UNCAL_ADMIN_NAME');
$emailValue=getenv('UNCAL_ADMIN_EMAIL');
$passwordValue=getenv('UNCAL_ADMIN_PASSWORD');
$name=trim((string)($nameValue!==false?$nameValue:readline('Nama admin: ')));
$email=mb_strtolower(trim((string)($emailValue!==false?$emailValue:readline('Email admin: '))));
$password=(string)($passwordValue!==false?$passwordValue:readline('Kata sandi admin (min. 12 karakter): '));
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12){fwrite(STDERR,"Nama/email tidak valid atau kata sandi terlalu pendek.\n");exit(1);}
$db=\App\Core\Database::connection();$db->beginTransaction();
try{$q=$db->prepare("INSERT INTO users(nama,email,password_hash,role,email_verified_at) VALUES(:name,:email,:hash,'admin',now()) ON CONFLICT(email) DO UPDATE SET nama=EXCLUDED.nama,password_hash=EXCLUDED.password_hash,role='admin',email_verified_at=COALESCE(users.email_verified_at,now()) RETURNING id_user");$q->execute(['name'=>$name,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);$q->fetchColumn();$admin=$db->prepare('INSERT INTO admin(nama,email,password_hash) VALUES(:name,:email,:hash) ON CONFLICT(email) DO UPDATE SET nama=EXCLUDED.nama,password_hash=EXCLUDED.password_hash');$admin->execute(['name'=>$name,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);$db->commit();fwrite(STDOUT,"Akun admin siap.\n");}catch(Throwable $e){$db->rollBack();fwrite(STDERR,"Gagal membuat admin: {$e->getMessage()}\n");exit(1);}
