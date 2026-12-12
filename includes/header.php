<?php
/**
 * @var string $sayfa_basligi
 * @var bool   $tam_genislik  true ise <main> kenar boşluksuz açılır (ana sayfa tanıtımı için)
 * @var bool   $koyu_baslangic true ise üst menü sayfa başında koyu (koyu tanıtım sahnesinin üstünde)
 */
$k = mevcut_kullanici();
$aranan = (string)($_GET['q'] ?? '');
$secili_kat = (string)($_GET['kategori'] ?? '');
$tam_genislik = $tam_genislik ?? false;
$koyu_baslangic = $koyu_baslangic ?? false;
$surum = fn(string $yol) => filemtime(ROOT_DIR . '/' . $yol);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f2ee">
    <title><?= e(isset($sayfa_basligi) ? $sayfa_basligi . ' · ' . SITE_ADI : SITE_ADI) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo-isaret.svg">
    <link rel="apple-touch-icon" href="assets/img/logo-isaret.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/light/style.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= $surum('assets/css/style.css') ?>">
</head>
<body class="<?= $koyu_baslangic ? 'koyu-baslangic' : '' ?>">

<header class="ust<?= $koyu_baslangic ? ' ust-koyu' : '' ?>" id="ust">
    <div class="ust-ic">
        <a href="index.php" class="logo" aria-label="<?= e(SITE_ADI) ?> ana sayfa">
            <span class="logo-isaret"><?= logo_glif() ?></span>
            <span class="logo-yazi"><?= e(SITE_ADI) ?></span>
        </a>

        <form class="arama" action="index.php" method="get" role="search">
            <svg class="arama-ikon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="<?= e($aranan) ?>" placeholder="Ara" aria-label="İlanlarda ara">
            <select name="kategori" aria-label="Kategori">
                <option value="">Tümü</option>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <option value="<?= e($anahtar) ?>" <?= $secili_kat === $anahtar ? 'selected' : '' ?>><?= e($isim) ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <nav class="ust-aksiyon" aria-label="Hesap">
            <?php if ($k): ?>
                <?php if (admin_mi($k)): ?><a href="admin.php" class="ust-link">Yönetim</a><?php endif; ?>
                <a href="hesabim.php" class="kullanici-rozet" title="Hesabım">
                    <span class="avatar avatar-kucuk"><?= e(bas_harfler($k['ad'])) ?></span>
                    <span class="kullanici-ad"><?= e($k['ad']) ?></span>
                </a>
                <a href="cikis.php" class="ust-link ust-link-soluk">Çıkış</a>
            <?php else: ?>
                <a href="giris.php" class="ust-link">Giriş</a>
                <a href="kayit.php" class="ust-link">Hesap aç</a>
            <?php endif; ?>
            <a href="ilan-olustur.php" class="btn btn-altin btn-kucuk">İlan ver</a>
        </nav>
    </div>
</header>

<main class="<?= $tam_genislik ? 'icerik-tam' : 'kap icerik' ?>">
<?php foreach (flash_al() as $f): ?>
    <div class="bildirim bildirim-<?= e($f['tip']) ?><?= $tam_genislik ? ' kap' : '' ?>"><?= e($f['mesaj']) ?></div>
<?php endforeach; ?>
