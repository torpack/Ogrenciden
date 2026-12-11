<?php
/** @var string $sayfa_basligi */
$k = mevcut_kullanici();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($sayfa_basligi) ? $sayfa_basligi . ' · ' . SITE_ADI : SITE_ADI) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="ust">
    <div class="kap ust-ic">
        <a href="index.php" class="logo"><?= e(SITE_ADI) ?></a>
        <nav>
            <a href="index.php">İlanlar</a>
            <?php if ($k): ?>
                <a href="ilan-olustur.php" class="btn btn-kucuk">+ İlan Ver</a>
                <a href="hesabim.php">Hesabım (<?= e($k['ad']) ?>)</a>
                <a href="cikis.php">Çıkış</a>
            <?php else: ?>
                <a href="giris.php">Giriş Yap</a>
                <a href="kayit.php" class="btn btn-kucuk">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="kap">
<?php foreach (flash_al() as $f): ?>
    <div class="bildirim bildirim-<?= e($f['tip']) ?>"><?= e($f['mesaj']) ?></div>
<?php endforeach; ?>
