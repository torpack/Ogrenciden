<?php
/**
 * @var string $sayfa_basligi
 * @var bool   $tam_genislik  true ise <main> kenar boşluksuz açılır (ana sayfa tanıtımı için)
 * @var bool   $koyu_baslangic true ise üst menü sayfa başında koyu (koyu tanıtım sahnesinin üstünde)
 */
$k = mevcut_kullanici();
$aranan = (string)($_GET['q'] ?? '');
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
    <link rel="apple-touch-icon" href="assets/img/ikon-180.png">
    <link rel="manifest" href="manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= e(SITE_ADI) ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/light/style.css">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/fill/style.css" media="(max-width: 760px)">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= $surum('assets/css/style.css') ?>">
</head>
<body class="<?= $koyu_baslangic ? 'koyu-baslangic' : '' ?> <?= e($govde_sinif ?? '') ?> <?= !empty($sekmeleri_gizle) ? 'sekmesiz' : 'sekmeli' ?>">

<header class="ust<?= $koyu_baslangic ? ' ust-koyu' : '' ?>" id="ust">
    <div class="ust-ic">
        <?php if (!empty($geri_url)): ?>
            <a href="<?= e($geri_url) ?>" class="ust-geri" data-geri aria-label="Geri"><i class="ph-light ph-caret-left" aria-hidden="true"></i></a>
        <?php endif; ?>
        <a href="index.php" class="logo<?= !empty($geri_url) ? ' logo-geri-var' : '' ?>" aria-label="<?= e(SITE_ADI) ?> ana sayfa">
            <span class="logo-isaret"><?= logo_glif() ?></span>
            <span class="logo-yazi"><?= e(SITE_ADI) ?></span>
        </a>

        <form class="arama" action="index.php" method="get" role="search">
            <svg class="arama-ikon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="<?= e($aranan) ?>" placeholder="Ara: araba, laptop, ders notu…" aria-label="İlanlarda ara" enterkeyhint="search">
        </form>

        <nav class="ust-aksiyon" aria-label="Hesap">
            <?php if ($k): ?>
                <?php if (admin_mi($k)): $uyari_sayi = ai_uyari_sayisi(); $uyari_url = $uyari_sayi ? 'admin.php?b=inceleme' : 'admin.php'; $uyari_et = $uyari_sayi ? " ($uyari_sayi AI uyarısı)" : ''; ?><a href="<?= $uyari_url ?>" class="ust-link ust-yonetim"<?= $uyari_sayi ? ' title="' . $uyari_sayi . ' ilan AI tarafından incelemeye işaretlendi"' : '' ?>>Yönetim<?php if ($uyari_sayi): ?><span class="ust-uyari-rozet" aria-label="<?= $uyari_sayi ?> AI uyarısı"><?= $uyari_sayi ?></span><?php endif; ?></a><a href="<?= $uyari_url ?>" class="ust-yonetim-ikon" aria-label="Yönetim paneli<?= e($uyari_et) ?>"><i class="ph-light ph-shield-check" aria-hidden="true"></i><?php if ($uyari_sayi): ?><span class="ust-uyari-rozet"><?= $uyari_sayi ?></span><?php endif; ?></a><?php endif; ?>
                <?php $okunmamis = okunmamis_mesaj_sayisi($k['id']); ?>
                <a href="mesajlar.php" class="ust-mesaj" title="Mesajlar" aria-label="Mesajlar<?= $okunmamis ? ', ' . $okunmamis . ' okunmamış' : '' ?>">
                    <i class="ph-light ph-chat-circle-text" aria-hidden="true"></i>
                    <span class="ust-mesaj-rozet" id="mesaj-rozet"<?= $okunmamis ? '' : ' hidden' ?>><?= $okunmamis ?></span>
                </a>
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
