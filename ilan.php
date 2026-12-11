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
    <?php $gorseller = $ilan['gorseller'] ?? []; ?>
    <?php if ($gorseller): ?>
        <div class="galeri">
            <img id="galeri-ana" class="galeri-ana" src="<?= e(gorsel_url($ilan['id'], $gorseller[0])) ?>" alt="<?= e($ilan['baslik']) ?>">
            <?php if (count($gorseller) > 1): ?>
                <div class="galeri-kucukler">
                    <?php foreach ($gorseller as $i => $g): ?>
                        <button type="button" class="galeri-kucuk<?= $i === 0 ? ' secili' : '' ?>" data-src="<?= e(gorsel_url($ilan['id'], $g)) ?>">
                            <img src="<?= e(gorsel_url($ilan['id'], $g)) ?>" alt="Görsel <?= $i + 1 ?>" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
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
