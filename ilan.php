<?php
require __DIR__ . '/includes/init.php';

$ilan = ilan_getir((string)($_GET['id'] ?? ''));
if (!$ilan) {
    http_response_code(404);
    $sayfa_basligi = 'İlan bulunamadı';
    require __DIR__ . '/includes/header.php';
    echo '<section class="kart"><h1>İlan bulunamadı</h1><p><a href="index.php">İlanlara dön</a></p></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$sahip = kullanici_bul_id($ilan['sahip_id']);
$benim = ($k = mevcut_kullanici()) && $k['id'] === $ilan['sahip_id'];

$sayfa_basligi = $ilan['baslik'];
require __DIR__ . '/includes/header.php';
?>
<article class="kart ilan-detay">
    <span class="etiket"><?= e(KATEGORILER[$ilan['kategori']] ?? $ilan['kategori']) ?></span>
    <h1><?= e($ilan['baslik']) ?></h1>
    <p class="fiyat"><?= $ilan['fiyat'] > 0 ? e(fiyat_bicim($ilan['fiyat'])) : 'Ücretsiz' ?></p>
    <p class="aciklama"><?= nl2br(e($ilan['aciklama'])) ?></p>
    <hr>
    <p class="soluk">
        İlan sahibi: <strong><?= e($sahip['ad'] ?? 'Bilinmeyen kullanıcı') ?></strong>
        · <?= e(date('d.m.Y H:i', strtotime($ilan['olusturma']))) ?>
    </p>
    <?php if ($benim): ?>
        <p class="bildirim bildirim-bilgi">Bu sizin ilanınız.</p>
    <?php endif; ?>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
