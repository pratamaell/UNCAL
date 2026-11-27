<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap/app.php';
$email = mb_strtolower(trim((string)($argv[1] ?? 'admin@uncal.id')));
$query = \App\Core\Database::connection()->prepare("SELECT id_user,email FROM users WHERE lower(email)=lower(:email) AND role='admin' LIMIT 1");
$query->execute(['email' => $email]);
$admin = $query->fetch();
if (!$admin) { fwrite(STDERR, "Akun admin tidak ditemukan.\n"); exit(1); }
$token = (new \App\Services\TokenService())->issue((int)$admin['id_user'], 'reset_password', 1440);
$config = require BASE_PATH . '/config/app.php';
$url = $config['base_url'] . '/atur-sandi?token=' . rawurlencode($token);
$html = '<p>Gunakan tautan ini dalam 24 jam: <a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Atur ulang kata sandi admin</a></p>';
if (!\App\Services\MailerFactory::make()->send($admin['email'], 'Atur ulang kata sandi UNCAL', $html)) { fwrite(STDERR, "Email tidak terkirim. Periksa konfigurasi email.\n"); exit(1); }
fwrite(STDOUT, "Tautan reset dibuat. Untuk MAIL_DRIVER=log, lihat storage/logs/mail.log.\n");
