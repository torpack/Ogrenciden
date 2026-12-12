<?php
/** @var string $sayfa_basligi */
$k = mevcut_kullanici();
$aranan = (string)($_GET['q'] ?? '');
$secili_kat = (string)($_GET['kategori'] ?? '');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($sayfa_basligi) ? $sayfa_basligi . ' · ' . SITE_ADI : SITE_ADI) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(ROOT_DIR . '/assets/css/style.css') ?>">
</head>
<body>

<div class="ust-serit">
    <div class="kap ust-serit-ic">
        <span>Öğrenciden öğrenciye · güvenli ikinci el</span>
        <nav>
            <?php if ($k): ?>
                <?php if (admin_mi($k)): ?><a href="admin.php" class="serit-admin">Yönetim Paneli</a><?php endif; ?>
                <a href="hesabim.php">Hesabım</a>
                <a href="cikis.php">Çıkış Yap</a>
            <?php else: ?>
                <a href="giris.php">Giriş Yap</a>
                <a href="kayit.php">Hesap Aç</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<header class="ust">
    <div class="kap ust-ic">
        <a href="index.php" class="logo" aria-label="<?= e(SITE_ADI) ?> ana sayfa">
            <span class="logo-isaret">Ö</span>
            <span class="logo-yazi"><?= e(SITE_ADI) ?></span>
        </a>

        <form class="arama" action="index.php" method="get" role="search">
            <select name="kategori" aria-label="Kategori">
                <option value="">Tüm Kategoriler</option>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <option value="<?= e($anahtar) ?>" <?= $secili_kat === $anahtar ? 'selected' : '' ?>><?= e($isim) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="search" name="q" value="<?= e($aranan) ?>" placeholder="Kelime veya ilan no ile ara" aria-label="Ara">
            <button type="submit" aria-label="Ara">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
        </form>

        <div class="ust-aksiyon">
            <?php if ($k): ?>
                <a href="hesabim.php" class="kullanici-rozet" title="Hesabım">
                    <span class="avatar avatar-kucuk"><?= e(bas_harfler($k['ad'])) ?></span>
                    <span class="kullanici-ad"><?= e($k['ad']) ?></span>
                </a>
            <?php endif; ?>
            <a href="ilan-olustur.php" class="btn btn-altin">Ücretsiz İlan Ver</a>
        </div>
    </div>
</header>

<main class="kap icerik">
<?php foreach (flash_al() as $f): ?>
    <div class="bildirim bildirim-<?= e($f['tip']) ?>"><?= e($f['mesaj']) ?></div>
<?php endforeach; ?>
