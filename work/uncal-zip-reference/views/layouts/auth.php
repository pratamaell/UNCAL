<?php /** @var string $content @var ?string $alihkan @var ?string $kelasBody */ ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'UNCAL') ?> · UNCAL</title>
    <?php if (!empty($alihkan)): ?><meta http-equiv="refresh" content="2;url=<?= e($alihkan) ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="<?= e($kelasBody ?? 'auth') ?>">
<?= $content ?>
</body>
</html>
