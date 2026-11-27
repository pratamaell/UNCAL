<?php /** @var string $path */ ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Admin') ?> · Admin UNCAL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="admin-desktop">
<aside class="sidebar">
    <header class="topbar-app merek"><h1>UNCAL Kurator</h1><a class="tombol-ikon" href="/jelajah" aria-label="Buka tampilan wisatawan"><img src="/assets/img/ikon-bagikan.svg" width="24" height="24" alt=""></a></header>
    <?php require __DIR__ . '/../admin/_menu.php'; ?>
</aside>
<main class="admin-utama"><?= $content ?></main>
</body>
</html>
